<script setup lang="ts">
defineProps<{ label: string, options: { key: string | number, title: string, url: string, active: boolean }[], allUrl: string }>()
const { t } = useLanguage()
</script>

<template>
  <nav class="filter" :aria-label="label">
    <span aria-hidden="true">{{ label }}</span>
    <ul class="plain-list">
      <li><SmartLink :to="allUrl" :aria-current="options.some((option) => option.active) ? undefined : 'true'">{{ t('all') }}</SmartLink></li>
      <li v-for="option in options" :key="option.key"><SmartLink :to="option.url" :aria-current="option.active ? 'true' : undefined">{{ option.title }}</SmartLink></li>
    </ul>
  </nav>
</template>

<style scoped>
.filter { display: flex; flex-wrap: wrap; align-items: baseline; gap: 0.5rem 1.25rem; margin-bottom: 1rem; }
.filter > span { font-weight: 700; min-width: 4rem; }
ul { display: flex; flex-wrap: wrap; gap: 0.5rem; }
a { display: block; padding: 0.35rem 1rem; border: 2px solid var(--line); border-radius: 999px; color: var(--ink); text-decoration: none; }
a:hover { border-color: var(--ink); }
[aria-current] { border-color: var(--petrol); background: var(--petrol); color: #fff; }
</style>
