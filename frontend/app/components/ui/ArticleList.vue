<script setup lang="ts">
import type { ArticleTeaser } from '#shared/cms'

withDefaults(defineProps<{ articles: ArticleTeaser[], tag?: 'h2' | 'h3' }>(), { tag: 'h3' })
const { date, tCode } = useLanguage()
</script>

<template>
  <ul class="plain-list">
    <li v-for="article in articles" :key="article.id">
      <ResponsiveImage v-if="article.image" :image="article.image" sizes="(min-width: 62rem) 25rem, 100vw" />
      <p class="meta"><time :datetime="article.publishedAt">{{ date(article.publishedAt) }}</time> · {{ tCode(`type.${article.articleType}`, 'kind.article') }}</p>
      <component :is="tag" class="item-title"><SmartLink :to="article.link">{{ article.title }}</SmartLink></component>
      <p v-if="article.abstract">{{ article.abstract }}</p>
    </li>
  </ul>
</template>

<style scoped>
ul { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 19rem), 1fr)); gap: 2.75rem clamp(1.5rem, 3vw, 2.5rem); }
li { position: relative; }
img { width: 100%; aspect-ratio: 3 / 2; object-fit: cover; margin-bottom: 1rem; border-radius: 4px; }
.meta { font-size: var(--step--1); color: var(--muted); }
.item-title { margin-block: 0.3rem 0.5rem; }
.item-title a { color: inherit; }
.item-title a::after { content: ''; position: absolute; inset: 0; }
</style>
