<script setup lang="ts">
import type { ArticleTeaser } from '#shared/cms'

const props = defineProps<{ headerHidden?: boolean, content: { header: string, data: {
  items: ArticleTeaser[], topic: { id: number } | null, topics: { id: number, title: string, url: string }[], allUrl: string
  pagination: { page: number, pages: number, previous: string | null, next: string | null }
} } }>()
const { t } = useLanguage()
const options = computed(() => props.content.data.topics.map((topic) => ({ key: topic.id, title: topic.title, url: topic.url, active: topic.id === props.content.data.topic?.id })))
const tag = useItemHeading(() => props.content.header)
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden" />
  <FilterLinks :label="t('filterTopic')" :options="options" :all-url="content.data.allUrl" class="topics" />
  <ArticleList :articles="content.data.items" :tag="tag" />
  <PageNavigation v-bind="content.data.pagination" />
</template>

<style scoped>
.topics { margin-bottom: 2.5rem; }
</style>
