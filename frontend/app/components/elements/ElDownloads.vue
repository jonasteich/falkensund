<script setup lang="ts">
import type { FileItem } from '#shared/cms'

defineProps<{ headerHidden?: boolean, content: { header: string, intro: string | null, files: FileItem[] } }>()
const { number } = useLanguage()
const size = (bytes: number) => (bytes < 1024 ? `${bytes} B` : bytes < 1_048_576 ? `${number(Math.round(bytes / 1024))} kB` : `${number(bytes / 1_048_576, { maximumFractionDigits: 1 })} MB`)
</script>

<template>
  <ElementHead :header="content.header" :intro="content.intro" :hidden="headerHidden" />
  <ul class="plain-list">
    <li v-for="file in content.files" :key="file.url">
      <a :href="file.url" download>{{ file.title || file.name }}</a>
      <span class="muted">{{ file.extension.toUpperCase() }}, {{ size(file.size) }}</span>
      <p v-if="file.description">{{ file.description }}</p>
    </li>
  </ul>
</template>

<style scoped>
ul { max-width: 52rem; border-bottom: 1px solid var(--line); }
li { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.25rem 1.5rem; padding-block: 1rem; border-top: 1px solid var(--line); }
a { font-weight: 650; }
p { width: 100%; }
</style>
