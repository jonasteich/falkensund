<script setup lang="ts">
import type { ContentElement } from '#shared/cms'

defineProps<{ elements: ContentElement[], narrow?: boolean }>()
</script>

<template>
  <div>
    <ContentElementSwitch v-for="element in elements" :key="element.id" :element="element" :narrow="narrow" />
  </div>
</template>
