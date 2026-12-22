<script setup lang="ts">
import type { ArticleProperties, CampaignProperties, CmsPage, EventDetail } from '#shared/cms'
import { flattenElements, hasEnded } from '#shared/cms'
import type { ResolvableLink, ResolvableMeta } from '@unhead/vue/types'
import { cmsPath, safePath } from '#shared/redirect'

// Another query string is another TYPO3 page variant, a fragment is not (tokens stay in the browser).
definePageMeta({ key: (route) => route.fullPath.replace(/#.*$/, '') })

const route = useRoute()
const { t } = useLanguage()
const path = route.fullPath.replace(/#.*$/, '')
const request = useCmsRequest()

const { data: answer } = await useAsyncData(`page:${path}`, async () => interpretAnswer(await request(cmsPath(path))))

const result = answer.value
if (result?.kind === 'redirect') {
  await navigateTo(result.url, { redirectCode: result.status, external: !result.url.startsWith('/'), replace: true })
} else if (result?.kind !== 'page') {
  const { data: site } = await useSite()
  if (result?.kind === 'error' && result.loginRequired && site.value?.site.login && !site.value.user?.logged) {
    await navigateTo({ path: site.value.site.login, query: { return: safePath(path) } }, { redirectCode: 302 })
  } else {
    throw createError({ statusCode: result?.status ?? 503, fatal: import.meta.client })
  }
}

const page = computed<CmsPage | null>(() => (answer.value?.kind === 'page' ? answer.value.page : null))
const article = computed(() => (page.value?.type === 'Article' ? (page.value.properties as ArticleProperties) : null))
const campaign = computed(() => (page.value?.type === 'Campaign' ? (page.value.properties as CampaignProperties) : null))
const ended = computed(() => campaign.value !== null && hasEnded(campaign.value, new Date()))

// The detail view of the calendar takes over the page: the heading of the list would be the wrong h1.
const eventElement = computed(() => (page.value ? flattenElements(page.value) : []).find((element) => element.type === 'fsevents_calendar' && element.content.data?.view === 'detail'))
const event = computed<EventDetail | null>(() => eventElement.value?.content.data.event ?? null)

const region = (name: 'colPos0' | 'colPos1' | 'colPos2' | 'colPos3') => {
  if (!page.value || ended.value) return []
  if (eventElement.value) return name === 'colPos0' ? [eventElement.value] : []
  const elements = page.value.content[name] ?? []
  // The head of a campaign takes the place of the stage and shows its buttons.
  return campaign.value ? elements.filter((element) => element.type !== 'fs_stage') : elements
}
const campaignStage = computed(() => page.value?.content.colPos1?.find((element) => element.type === 'fs_stage')?.content)
provide('pageTitle', computed(() => (hasStage.value ? null : page.value?.title)))
const hasStage = computed(() => region('colPos1').some((element) => element.type === 'fs_stage'))
const showCrumbs = computed(() => (page.value?.breadcrumbs.length ?? 0) > 1 && page.value?.appearance.backendLayout !== 'landing')
const isPreview = computed(() => 'ADMCMD_prev' in route.query)

useHead({
  title: () => page.value?.seo.title,
  meta: () => (page.value?.seo.meta ?? []).filter((tag) => tag.name !== 'generator') as unknown as ResolvableMeta[],
  link: () => (page.value?.seo.link ?? []) as unknown as ResolvableLink[],
})
</script>

<template>
  <SiteShell :languages="page?.i18n">
  <div v-if="page" :class="['page', `page--${page.appearance.backendLayout}`]" :data-campaign="campaign?.theme">
    <p v-if="isPreview" class="preview" role="status">{{ t('preview') }}</p>
    <Breadcrumbs v-if="showCrumbs" :items="page.breadcrumbs" :last="event?.title" />

    <ArticleHead v-if="article" :page="page" :properties="article" />
    <CampaignHead v-else-if="campaign" :page="page" :properties="campaign" :ended="ended" :stage="campaignStage" />
    <h1 v-else-if="!hasStage && !event" class="wrap page-title">{{ page.title }}</h1>

    <ContentRegion v-if="region('colPos1').length" :elements="region('colPos1')" class="region--stage" />
    <div v-if="region('colPos0').length || region('colPos2').length" :class="['page-body', { 'wrap page-body--sidebar': region('colPos2').length }]">
      <ContentRegion :elements="region('colPos0')" class="region" :narrow="Boolean(article)" />
      <aside v-if="region('colPos2').length" class="region"><ContentRegion :elements="region('colPos2')" class="sidebar" /></aside>
    </div>
    <ArticleFoot v-if="article" :properties="article" />
    <ContentRegion v-if="region('colPos3').length" :elements="region('colPos3')" class="region region--below" />
  </div>
  </SiteShell>
</template>

<style scoped>
.preview { padding: 0.6rem var(--gutter); background: var(--signal); color: #06292b; font-weight: 700; text-align: center; }
.page-title { padding-top: clamp(2rem, 5vw, 4rem); }
.region--below { background: var(--mint); }
.region--below:not(:has(> .element:not([data-type='fs_cta_banner'], [data-type='fs_section']))) { padding: 0; }
.sidebar > :deep(.element + .element) { margin-top: var(--space); }
.sidebar :deep(h2) { font-size: var(--step-2); }
@media (min-width: 62rem) {
  .page-body--sidebar { display: grid; grid-template-columns: minmax(0, 2fr) minmax(16rem, 1fr); gap: clamp(2.5rem, 6vw, 6rem); }
  .page-body--sidebar :deep(.wrap) { width: 100%; }
}
</style>
