<script setup lang="ts">
import type { EventTeaser } from '#shared/cms'

const props = defineProps<{ headerHidden?: boolean, content: { header: string, data: { items: EventTeaser[], listUrl: string } } }>()
const { t } = useLanguage()
const tag = useItemHeading(() => props.content.header)
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden" />
  <EventList v-if="content.data.items.length" :events="content.data.items" :tag="tag" />
  <p v-else>{{ t('eventNone') }}</p>
  <p class="more"><SmartLink :to="content.data.listUrl" class="button button--quiet">{{ t('eventAll') }}</SmartLink></p>
</template>

<style scoped>
.more { margin-top: 2rem; }
</style>
