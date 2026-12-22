<script setup lang="ts">
import type { NuxtError } from '#app'

const props = defineProps<{ error: NuxtError }>()
const { t, language } = useLanguage()
const { data: site } = await useSite().catch(() => ({ data: ref(null) }))

const status = computed(() => Number(props.error.statusCode) || 500)
const text = computed(() => {
  if (status.value === 404) return { title: t('error404'), body: t('error404Text') }
  if (status.value === 403) return { title: t('error403'), body: t('error403Text') }
  if (status.value === 503) return { title: t('error503'), body: t('error503Text') }
  return { title: t('errorTitle'), body: t('error503Text') }
})
const leave = (to: string) => clearError({ redirect: to })

useHead({
  title: () => text.value.title,
  htmlAttrs: { 'lang': () => (language.value === 'en' ? 'en' : 'de'), 'data-language': language, 'data-theme': () => site.value?.site.theme ?? 'stadtwerke' },
  meta: [{ name: 'viewport', content: 'width=device-width, initial-scale=1' }, { name: 'robots', content: 'noindex' }],
})
</script>

<template>
  <SiteShell @navigate="leave">
    <div class="region wrap failure">
    <!-- A pipe with a gap: the only page where the line is broken -->
    <svg viewBox="0 0 600 60" aria-hidden="true"><path d="M0 30H230M370 30H600" /><circle cx="230" cy="30" r="14" /><circle cx="370" cy="30" r="14" /></svg>
    <h1>{{ text.title }}</h1>
    <p class="lead">{{ text.body }}</p>
    <p class="failure-actions">
      <a class="button" :href="site?.site.home ?? '/'" @click.prevent="leave(site?.site.home ?? '/')">{{ t('toHome') }}</a>
      <a v-if="site?.site.search" class="button button--quiet" :href="site.site.search" @click.prevent="leave(site.site.search)">{{ t('search') }}</a>
    </p>
    </div>
  </SiteShell>
</template>

<style scoped>
.failure > * + * { margin-top: 1.5rem; }
.failure svg { width: min(100%, 37.5rem); }
.failure path { stroke: var(--heat); stroke-width: 10; fill: none; }
.failure circle { fill: #fff; stroke: var(--heat); stroke-width: 8; }
.failure-actions { display: flex; flex-wrap: wrap; gap: 0.75rem; }
</style>
