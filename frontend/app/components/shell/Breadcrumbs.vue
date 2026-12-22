<script setup lang="ts">
import type { MenuItem } from '#shared/cms'

const props = defineProps<{ items: MenuItem[], last?: string }>()
const { t } = useLanguage()
const parents = computed(() => (props.last ? props.items : props.items.filter((item) => !item.current)))
const current = computed(() => props.last ?? props.items.find((item) => item.current)?.title)
</script>

<template>
  <nav class="crumbs wrap" :aria-label="t('breadcrumb')">
    <ol class="plain-list">
      <li v-for="item in parents" :key="item.link"><SmartLink :to="item.link">{{ item.title }}</SmartLink></li>
      <li v-if="current" aria-current="page">{{ current }}</li>
    </ol>
  </nav>
</template>

<style scoped>
.crumbs { padding-block: 1.1rem; font-size: var(--step--1); }
ol { display: flex; flex-wrap: wrap; gap: 0.25rem 0; }
li { display: flex; align-items: center; color: var(--muted); }
/* Nodes on a line */
li + li::before { content: ''; width: 1.5rem; height: 2px; margin-inline: 0.6rem; background: var(--line); }
</style>
