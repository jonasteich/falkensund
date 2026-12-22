import type { CmsPage, ContentElement, Problem, SiteData } from '#shared/cms'
import { flattenElements, languageOf } from '#shared/cms'
import { hasText, translate, type TextKey } from '#shared/texts'

export type CmsAnswer =
  | { kind: 'page', page: CmsPage }
  | { kind: 'redirect', url: string, status: number }
  | { kind: 'error', status: number, loginRequired: boolean }

export function useLanguage() {
  const route = useRoute()
  // Error pages keep the address, so the language always follows from the path.
  const current = computed(() => languageOf(route.path))
  const t = (key: TextKey, values?: Record<string, string | number>) => translate(current.value.language, key, values)
  /** For codes sent by the API: known ones are translated, anything else gets a general text. */
  const tCode = (key: string, fallback: TextKey = 'invalid') => t(hasText(key) ? key : fallback)
  const locale = computed(() => (current.value.language === 'en' ? 'en-GB' : 'de-DE'))
  const date = (value: string, style: Intl.DateTimeFormatOptions = { day: 'numeric', month: 'long', year: 'numeric' }) =>
    new Intl.DateTimeFormat(locale.value, { timeZone: 'Europe/Berlin', ...style }).format(new Date(value))
  const dateTime = (value: string) => date(value, { day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' })
  const time = (value: string) => date(value, { hour: '2-digit', minute: '2-digit' })
  const number = (value: number, options?: Intl.NumberFormatOptions) => new Intl.NumberFormat(locale.value, options).format(value)
  return { language: computed(() => current.value.language), prefix: computed(() => current.value.prefix), locale, t, tCode, date, dateTime, time, number }
}

/** On the server the request keeps the cookies of the visitor and hands new ones back. */
export function useCmsRequest() {
  const event = useRequestEvent()
  const fetcher = useRequestFetch()
  return async <T>(path: string, init: { method?: 'GET' | 'POST', body?: URLSearchParams } = {}): Promise<{ status: number, data: T }> => {
    const response = await fetcher.raw<T>('/_cms', {
      method: init.method ?? 'GET',
      query: { path },
      body: init.body?.toString(),
      headers: { accept: 'application/json', ...(init.body ? { 'content-type': 'application/x-www-form-urlencoded' } : {}) },
      ignoreResponseError: true,
      responseType: 'json',
    })
    if (event) for (const cookie of response.headers.getSetCookie()) appendResponseHeaderOnce(event, cookie)
    return { status: response.status, data: response._data as T }
  }
}

function appendResponseHeaderOnce(event: NonNullable<ReturnType<typeof useRequestEvent>>, cookie: string) {
  const existing = [event.node.res.getHeader('set-cookie') ?? []].flat().map(String)
  if (!existing.includes(cookie)) event.node.res.setHeader('set-cookie', [...existing, cookie])
}

export async function interpretAnswer(answer: { status: number, data: unknown }): Promise<CmsAnswer> {
  const data = answer.data as Record<string, unknown> & { redirect?: { url: string, status: number } } | null
  if (data?.redirect) return { kind: 'redirect', ...data.redirect }
  // EXT:headless describes shortcuts and mount points this way
  if (typeof data?.redirectUrl === 'string') return { kind: 'redirect', url: data.redirectUrl, status: Number(data.statusCode) || 307 }
  if (answer.status >= 400 || !data || !('content' in data)) {
    return { kind: 'error', status: answer.status >= 400 ? answer.status : 502, loginRequired: data?.loginRequired === true }
  }
  return { kind: 'page', page: data as unknown as CmsPage }
}

/** Navigation, contact data and login state of the current language. */
export function useSite() {
  const { prefix } = useLanguage()
  const request = useCmsRequest()
  return useAsyncData(
    () => `site:${prefix.value}`,
    async () => {
      const { status, data } = await request<SiteData>(`${prefix.value}/?type=834`)
      if (status !== 200 || !data?.navigation) throw createError({ statusCode: status >= 400 ? status : 503, statusMessage: 'Navigation unavailable' })
      return data
    },
  )
}

/** Sends a form of an Extbase plugin. The answer is a bare document or the page with the plugin inside. */
export function usePluginSubmit() {
  const request = useCmsRequest()
  return async <T>(type: string, action: string, fields: Record<string, string | undefined | null>): Promise<{ status: number, result: T | null, redirect: string | null }> => {
    const body = new URLSearchParams()
    for (const [name, value] of Object.entries(fields)) if (value !== undefined && value !== null) body.set(name, value)
    const { status, data } = await request<CmsPage & { redirect?: { url: string } }>(action, { method: 'POST', body })
    if (data?.redirect) return { status, result: null, redirect: data.redirect.url }
    if (!data?.content) return { status, result: data as T, redirect: null }
    const element = flattenElements(data).find((item: ContentElement) => item.type === type)
    return { status, result: (element?.content as T) ?? null, redirect: null }
  }
}

/** JSON API of TYPO3 in the current language. */
export function useApi() {
  const { prefix } = useLanguage()
  return async <T>(path: string, body?: object): Promise<{ status: number, data: T | null, problem: Problem | null }> => {
    try {
      const response = await $fetch.raw<T>(`${prefix.value}/_api/v1/${path}`, { method: body ? 'POST' : 'GET', body, ignoreResponseError: true })
      const ok = response.status < 400
      return { status: response.status, data: ok ? (response._data as T) : null, problem: ok ? null : ((response._data as Problem) ?? { status: response.status, code: 'unknown' }) }
    } catch {
      return { status: 0, data: null, problem: { status: 0, code: 'network' } }
    }
  }
}
