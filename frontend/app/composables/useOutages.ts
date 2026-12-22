import type { OutageList } from '#shared/cms'

/** Current outages. The server renders them, the webhook of TYPO3 keeps open pages up to date (server/routes/live). */
export function useOutages(commodity: MaybeRefOrGetter<string> = 'all') {
  const { prefix } = useLanguage()
  const api = useApi()
  const request = useRequestFetch()
  const { data, refresh } = useAsyncData(
    () => `outages:${prefix.value}`,
    async () => {
      if (import.meta.server) return await request<OutageList>(`${prefix.value}/_api/v1/outages`).catch(() => null)
      return (await api<OutageList>('outages')).data
    },
  )
  const outages = computed<OutageList | null>(() => {
    const wanted = toValue(commodity)
    if (!data.value || wanted === 'all' || !wanted) return data.value ?? null
    const only = (list: OutageList['current']) => list.filter((outage) => outage.commodity === wanted)
    return { ...data.value, current: only(data.value.current), planned: only(data.value.planned), resolved: only(data.value.resolved) }
  })

  let source: EventSource | undefined
  onMounted(() => {
    source = new EventSource('/live/outages')
    source.addEventListener('outage', () => void refresh())
  })
  onUnmounted(() => source?.close())

  return { outages, failed: computed(() => data.value === null) }
}
