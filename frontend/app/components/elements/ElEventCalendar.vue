<script setup lang="ts">
import type { EventDetail, EventTeaser } from '#shared/cms'

type Data =
  | { view: 'detail', listUrl: string, event: EventDetail }
  | {
    view: 'list', items: EventTeaser[], pagination: { page: number, pages: number, previous: string | null, next: string | null }
    filters: { resetUrl: string, categories: { id: number, title: string, active: boolean, url: string }[], months: { value: string, active: boolean, url: string }[] }
  }
const props = defineProps<{ headerHidden?: boolean, content: { header: string, data: Data } }>()
const { t, date } = useLanguage()
const list = computed(() => (props.content.data.view === 'list' ? props.content.data : null))
const topics = computed(() => list.value?.filters.categories.map((item) => ({ key: item.id, ...item })) ?? [])
const months = computed(() => list.value?.filters.months.map((item) => ({ key: item.value, title: date(`${item.value}-15T12:00:00Z`, { month: 'long', year: 'numeric' }), url: item.url, active: item.active })) ?? [])
const tag = useItemHeading(() => props.content.header)
</script>

<template>
  <EventDetailView v-if="content.data.view === 'detail'" :event="content.data.event" :list-url="content.data.listUrl" />
  <template v-else-if="list">
    <ElementHead :header="content.header" :hidden="headerHidden" />
    <FilterLinks :label="t('filterTopic')" :options="topics" :all-url="list.filters.resetUrl" />
    <FilterLinks :label="t('filterMonth')" :options="months" :all-url="list.filters.resetUrl" class="months" />
    <EventList v-if="list.items.length" :events="list.items" :tag="tag" />
    <p v-else>{{ t('eventNone') }}</p>
    <PageNavigation v-bind="list.pagination" />
  </template>
</template>

<style scoped>
.months { margin-bottom: 2.5rem; }
</style>
