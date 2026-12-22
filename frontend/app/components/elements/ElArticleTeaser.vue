<script setup lang="ts">
import type { ArticleTeaser, Link } from '#shared/cms'

const props = defineProps<{ headerHidden?: boolean, content: { header: string, ctaLabel: string, ctaLink: Link | null, articles: ArticleTeaser[] } }>()
const { t } = useLanguage()
const tag = useItemHeading(() => props.content.header)
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden" />
  <ArticleList :articles="content.articles" :tag="tag" />
  <p v-if="content.ctaLink" class="more"><SmartLink :to="content.ctaLink" class="button button--quiet">{{ content.ctaLabel || t('readMore') }}</SmartLink></p>
</template>

<style scoped>
.more { margin-top: 2.25rem; }
</style>
