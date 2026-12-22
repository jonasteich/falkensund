<script setup lang="ts">
defineProps<{ content: { header: string, text: string, level: 'info' | 'success' | 'warning' | 'danger' } }>()
</script>

<template>
  <div class="notice" :data-level="content.level" role="note">
    <h2 v-if="content.header">{{ content.header }}</h2>
    <RichText :html="content.text" />
  </div>
</template>

<style scoped>
.notice { max-width: 52rem; padding: 1.4rem 1.6rem; border-radius: 6px; background: var(--mint); color: #06292b; }
.notice[data-level='success'] { background: #d9eedf; }
.notice[data-level='warning'] { background: var(--signal); }
.notice[data-level='danger'] { background: #b3261e; color: #fff; }
.notice :deep(a) { color: inherit; font-weight: 700; }
h2 { margin-bottom: 0.5rem; font-size: var(--step-2); }
</style>
