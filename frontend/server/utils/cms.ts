import type { H3Event } from 'h3'

/** Request headers TYPO3 needs. Everything else stays here, above all Host, Origin and hop-by-hop headers. */
const FORWARDED = ['accept', 'accept-language', 'content-type', 'cookie', 'referer', 'user-agent']
const RETURNED = ['content-type', 'content-disposition', 'cache-control', 'retry-after', 'x-ratelimit-remaining', 'x-robots-tag']

/** "www.example.org=https://cms.example.org other.example.org=…": plain text, because JSON does not survive every env file. */
export function parseOrigins(value: string): Record<string, string> {
  return Object.fromEntries(value.split(/\s+/).filter(Boolean).map((entry) => {
    const [host = '', origin = ''] = entry.split(/=(.*)/s)
    return [host.toLowerCase(), new URL(origin).origin]
  }))
}

/** The path is only ever appended to a configured origin. The backend is not reachable through the website. */
export function isAllowedPath(path: string): boolean {
  let decoded: string
  try {
    decoded = decodeURIComponent(path.split('?')[0]!)
  } catch {
    return false
  }
  return (
    decoded.startsWith('/') &&
    !decoded.startsWith('//') &&
    !/[\\\0]|(^|\/)\.\.?(\/|$)/.test(decoded) &&
    !/^\/+typo3(\/|$)/i.test(decoded)
  )
}

export function cmsOrigin(event: H3Event): string {
  const host = (getRequestHeader(event, 'host') ?? '').replace(/:\d+$/, '').toLowerCase()
  const origin = parseOrigins(useRuntimeConfig(event).cmsOrigins)[host]
  if (!origin) throw createError({ statusCode: 421, statusMessage: 'Unknown website' })
  return origin
}

/** Requests TYPO3 with the identity of the visitor. Redirects are returned, not followed. */
export async function requestCms(event: H3Event, path: string, init: { method?: string; body?: Uint8Array } = {}): Promise<Response> {
  if (!isAllowedPath(path)) throw createError({ statusCode: 404, statusMessage: 'Not Found' })
  const headers = new Headers()
  for (const name of FORWARDED) {
    const value = getRequestHeader(event, name)
    if (value) headers.set(name, value)
  }
  const client = getRequestHeader(event, 'x-forwarded-for') ?? event.node.req.socket.remoteAddress
  if (client) headers.set('x-forwarded-for', client)
  headers.set('x-forwarded-proto', getRequestHeader(event, 'x-forwarded-proto') ?? 'https')
  try {
    return await fetch(cmsOrigin(event) + path, {
      method: init.method ?? 'GET',
      headers,
      body: init.body as BodyInit | undefined,
      redirect: 'manual',
      signal: AbortSignal.timeout(20_000),
    })
  } catch (error) {
    if (isError(error)) throw error
    console.error('[cms]', path, error)
    throw createError({ statusCode: 503, statusMessage: 'Service Unavailable' })
  }
}

/** Passes status, body, selected headers and all cookies on to the browser. */
export async function sendCmsResponse(event: H3Event, response: Response): Promise<Uint8Array | null> {
  setResponseStatus(event, response.status)
  for (const name of RETURNED) {
    const value = response.headers.get(name)
    if (value) setResponseHeader(event, name, value)
  }
  for (const cookie of response.headers.getSetCookie()) appendResponseHeader(event, 'set-cookie', cookie)
  return response.status === 204 ? null : new Uint8Array(await response.arrayBuffer())
}
