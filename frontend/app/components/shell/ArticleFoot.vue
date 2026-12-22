<script setup lang="ts">
import type { ArticleProperties } from '#shared/cms'

defineProps<{ properties: ArticleProperties }>()
const { t } = useLanguage()
</script>

<template>
  <div class="wrap foot">
    <PersonCard v-if="properties.author" :person="properties.author" />
    <section v-if="properties.related.length">
      <h2>{{ t('related') }}</h2>
      <ArticleList :articles="properties.related" />
    </section>
  </div>
</template>

<style scoped>
.foot { padding-bottom: var(--space); }
.foot > * + * { margin-top: var(--space); }
h2 { margin-bottom: 1.5rem; }
</style>
