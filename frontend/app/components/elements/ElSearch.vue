<script setup lang="ts">
interface SearchAnswer {
  query: string, page: number, pages: number, total: number, facets: Record<string, number>, suggestion: string | null
  results: { title: string, href: string, kind: string, startsAt: string | null, excerpt: { text: string, match: boolean }[] }[]
}
defineProps<{ headerHidden?: boolean, content: { header: string } }>()
const { t, tCode, dateTime, prefix } = useLanguage()
const route = useRoute()
const router = useRouter()
const fetcher = useRequestFetch()
const api = useApi()

const query = computed(() => String(route.query.q ?? '').trim())
const kind = computed(() => (typeof route.query.kind === 'string' ? route.query.kind : ''))
const page = computed(() => Math.max(1, Number(route.query.page) || 1))
const input = ref(query.value)

const { data, status } = await useAsyncData(`search:${route.fullPath}`, async () => {
  if (!query.value) return { state: 'empty' as const }
  if (query.value.length < 2) return { state: 'short' as const }
  const parameters = new URLSearchParams({ q: query.value, page: String(page.value), ...(kind.value ? { kind: kind.value } : {}) })
  try {
    return { state: 'found' as const, answer: await fetcher<SearchAnswer>(`${prefix.value}/_api/v1/search?${parameters}`) }
  } catch {
    return { state: 'failed' as const }
  }
})
const answer = computed(() => (data.value?.state === 'found' ? data.value.answer : null))
const link = (changes: { q?: string, kind?: string, page?: number }) => {
  const merged = { q: query.value, kind: kind.value, page: 1, ...changes }
  const parameters = new URLSearchParams({ q: merged.q })
  if (merged.kind) parameters.set('kind', merged.kind)
  if (merged.page > 1) parameters.set('page', String(merged.page))
  return `${route.path}?${parameters}`
}
const kinds = computed(() => Object.entries(answer.value?.facets ?? {}).filter(([, count]) => count > 0).map(([key, count]) => ({ key, title: `${tCode(`kind.${key}`)} (${count})`, url: link({ kind: key }), active: key === kind.value })))

// Suggestions: a native list, so keyboard and screen reader behaviour comes with the browser.
const suggestions = ref<{ title: string, href: string }[]>([])
let timer: ReturnType<typeof setTimeout> | undefined
watch(input, (value) => {
  clearTimeout(timer)
  const chosen = suggestions.value.find((item) => item.title === value)
  if (chosen) return void router.push(chosen.href)
  timer = setTimeout(async () => {
    if (value.trim().length < 2) return
    const { data: found } = await api<{ suggestions: { title: string, href: string }[] }>(`search/suggest?${new URLSearchParams({ q: value.trim() })}`)
    if (input.value === value) suggestions.value = found?.suggestions ?? []
  }, 200)
})
onUnmounted(() => clearTimeout(timer))
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden" />
  <form class="search" role="search" :action="route.path" @submit.prevent="router.push(link({ q: input.trim(), kind: '' }))">
    <label for="search-query">{{ t('searchFor') }}</label>
    <input id="search-query" v-model="input" name="q" type="search" list="search-suggestions" autocomplete="off" maxlength="100">
    <datalist id="search-suggestions"><option v-for="item in suggestions" :key="item.href" :value="item.title" /></datalist>
    <button class="button" type="submit">{{ t('search') }}</button>
  </form>
  <div aria-live="polite" :aria-busy="status === 'pending'">
    <StatusMessage v-if="data?.state === 'failed'" tone="error">{{ t('searchFailed') }}</StatusMessage>
    <p v-else-if="data?.state === 'short'">{{ t('searchShort') }}</p>
    <template v-else-if="answer">
      <h2 class="hits">{{ answer.total ? t('searchHits', { n: answer.total, q: query }) : t('searchNone', { q: query }) }}</h2>
      <p v-if="answer.suggestion"><SmartLink :to="link({ q: answer.suggestion, kind: '' })">{{ t('searchDidYouMean', { q: answer.suggestion }) }}</SmartLink></p>
      <FilterLinks v-if="kinds.length > 1 || kind" :label="t('filterKind')" :options="kinds" :all-url="link({ kind: '' })" class="kinds" />
      <ol class="plain-list results">
        <li v-for="result in answer.results" :key="result.href">
          <h3><SmartLink :to="result.href">{{ result.title }}</SmartLink></h3>
          <p v-if="result.startsAt" class="date">{{ dateTime(result.startsAt) }}</p>
          <p><template v-for="(part, index) in result.excerpt" :key="index"><mark v-if="part.match">{{ part.text }}</mark><template v-else>{{ part.text }}</template></template></p>
        </li>
      </ol>
      <PageNavigation :page="answer.page" :pages="answer.pages" :previous="answer.page > 1 ? link({ page: answer.page - 1 }) : null" :next="answer.page < answer.pages ? link({ page: answer.page + 1 }) : null" />
    </template>
  </div>
</template>

<style scoped>
.search { display: grid; grid-template-columns: 1fr auto; gap: 0.6rem; max-width: 46rem; margin-bottom: 2.5rem; }
label { grid-column: 1 / -1; font-weight: 650; }
input { min-height: 3.4rem; min-width: 0; padding: 0.6rem 1.2rem; border: 2px solid var(--ink); border-radius: 999px; font-size: var(--step-1); }
.hits { margin-bottom: 1rem; font-size: var(--step-2); }
.kinds { margin-top: 1rem; }
.results { max-width: 46rem; }
.results li { padding-block: 1.3rem; border-top: 1px solid var(--line); }
.results h3 { font-size: var(--step-1); margin-bottom: 0.3rem; }
.date { font-weight: 650; }
mark { background: var(--signal); color: #06292b; }
</style>
