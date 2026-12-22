<script setup lang="ts">
import type { ArticleProperties, CmsPage } from '#shared/cms'

const props = defineProps<{ page: CmsPage, properties: ArticleProperties }>()
const { t, tCode, date } = useLanguage()
const image = computed(() => props.page.media[0])
</script>

<template>
  <header class="article-head wrap">
    <div class="intro">
      <p class="kind">{{ tCode(`type.${properties.articleType}`, 'kind.article') }}<template v-for="category in properties.categories" :key="category.id"> · {{ category.title }}</template></p>
      <h1>{{ page.title }}</h1>
      <p v-if="page.subtitle" class="subtitle">{{ page.subtitle }}</p>
      <p v-if="page.abstract" class="lead">{{ page.abstract }}</p>
      <p class="muted by">
        <time :datetime="properties.publishedAt">{{ t('published', { date: date(properties.publishedAt) }) }}</time><template v-if="properties.author"> · {{ t('byAuthor', { name: properties.author.name }) }}</template>
      </p>
    </div>
    <ResponsiveImage v-if="image" :image="image" eager sizes="(min-width: 62rem) 40rem, 100vw" />
  </header>
</template>

<style scoped>
.article-head { display: grid; gap: 2rem; padding-top: clamp(1.75rem, 4vw, 3.5rem); }
.intro > * + * { margin-top: 1rem; }
.kind { font-weight: 700; color: var(--petrol); }
h1 { font-size: clamp(2.2rem, 1.6rem + 2.4vw, 3.6rem); }
.subtitle { font: 500 var(--step-2)/1.2 var(--display); }
.by { font-size: var(--step--1); }
img { width: 100%; border-radius: 4px; }
@media (min-width: 62rem) { .article-head { grid-template-columns: 1fr 1fr; gap: 4rem; align-items: center; } }
</style>
