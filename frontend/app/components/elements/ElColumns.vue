<script setup lang="ts">
import type { ContentElement } from '#shared/cms'

defineProps<{ headerHidden?: boolean, content: { header: string, columns: { colPos: number, elements: ContentElement[] }[] } }>()
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden" />
  <div class="columns" :style="{ '--count': content.columns.length }">
    <div v-for="column in content.columns" :key="column.colPos">
      <ContentElementSwitch v-for="element in column.elements" :key="element.id" :element="element" nested />
    </div>
  </div>
</template>

<style scoped>
.columns { display: grid; gap: 2.5rem clamp(2rem, 5vw, 4.5rem); }
.element + .element { margin-top: 2.5rem; }
.columns :deep(h2) { font-size: var(--step-2); }
@media (min-width: 50rem) { .columns { grid-template-columns: repeat(var(--count), minmax(0, 1fr)); } }
</style>
