<script setup lang="ts">
import type { MenuItem } from '#shared/cms'

defineProps<{ headerHidden?: boolean, content: { header: string, menu: MenuItem[] } }>()
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden" />
  <ul class="plain-list branches">
    <li v-for="item in content.menu" :key="item.link"><SmartLink :to="item.link">{{ item.title }}</SmartLink></li>
  </ul>
</template>

<style scoped>
.branches { display: grid; grid-template-columns: repeat(auto-fill, minmax(17rem, 1fr)); gap: 0 2.5rem; }
a { position: relative; display: block; padding: 0.9rem 0 0.9rem 2.4rem; border-top: 1px solid var(--line); font: 600 var(--step-1)/1.25 var(--display); text-decoration: none; }
a::before { content: ''; position: absolute; left: 0; top: 1.05rem; width: 1.25rem; height: 1.25rem; border: 5px solid var(--petrol); border-radius: 50%; }
a:hover::before { background: var(--signal); }
a:hover { text-decoration: underline; }
</style>
