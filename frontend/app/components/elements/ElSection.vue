<script setup lang="ts">
import type { ContentElement } from '#shared/cms'

const props = defineProps<{ headerHidden?: boolean, content: { header: string, tone: string, columns: { colPos: number, elements: ContentElement[] }[] } }>()
const elements = computed(() => props.content.columns.flatMap((column) => column.elements))
</script>

<template>
  <div :class="['section', content.tone === 'petrol' && 'ground']" :data-tone="content.tone || 'light'">
    <div class="wrap">
      <ElementHead :header="content.header" :hidden="headerHidden" />
      <ContentElementSwitch v-for="element in elements" :key="element.id" :element="element" nested />
    </div>
  </div>
</template>

<style scoped>
.section { padding-block: var(--space); }
.section[data-tone='light'] { background: var(--mint-light); }
.section[data-tone='signal'] { background: var(--signal); color: #06292b; }
.element + .element { margin-top: 3rem; }
</style>
