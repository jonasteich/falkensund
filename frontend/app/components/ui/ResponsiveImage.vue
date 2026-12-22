<script setup lang="ts">
import type { ImageFile } from '#shared/cms'

const props = withDefaults(defineProps<{ image: ImageFile, sizes?: string, eager?: boolean }>(), { sizes: '100vw' })
const srcset = computed(() => props.image.srcset?.map((source) => `${source.url} ${source.width}w`).join(', '))
</script>

<template>
  <img
    :src="image.url" :srcset="srcset" :sizes="srcset ? sizes : undefined" :width="image.width" :height="image.height"
    :alt="image.alt" :loading="eager ? 'eager' : 'lazy'" :fetchpriority="eager ? 'high' : undefined" decoding="async"
  >
</template>
