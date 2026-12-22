<script setup lang="ts">
/** Raw HTML is reserved for administrators (see the editor groups). Scripts in it are stopped by the CSP. */
defineProps<{ content: { header?: string, bodytext: string } }>()
</script>

<template>
  <!-- eslint-disable-next-line vue/no-v-html -->
  <div v-html="content.bodytext" />
</template>
