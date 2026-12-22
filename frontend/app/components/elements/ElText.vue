<script setup lang="ts">
import type { ImageFile } from '#shared/cms'

const props = defineProps<{
  headerHidden?: boolean
  content: { header: string, subheader?: string, bodytext?: string, media?: ImageFile[], imageOrientation?: number }
}>()
const images = computed(() => (props.content.media ?? []).filter((file) => file.type === 'image'))
// Core values of tt_content.imageorient: 0-2 above, 8-10 below, 17/25 beside on the right, 18/26 on the left
const placement = computed(() => {
  const orientation = props.content.imageOrientation ?? 0
  if ([17, 25].includes(orientation)) return 'right'
  if ([18, 26].includes(orientation)) return 'left'
  return orientation >= 8 && orientation <= 10 ? 'below' : 'above'
})
</script>

<template>
  <div :class="images.length ? ['text-media', `text-media--${placement}`] : undefined">
    <div v-if="images.length" class="pictures">
      <figure v-for="image in images" :key="image.url">
        <ResponsiveImage :image="image" sizes="(min-width: 62rem) 36rem, 100vw" />
        <figcaption v-if="image.description || image.copyright">{{ [image.description, image.copyright && `© ${image.copyright}`].filter(Boolean).join(' ') }}</figcaption>
      </figure>
    </div>
    <div>
      <ElementHead :header="content.header" :subheader="content.subheader" :hidden="headerHidden" />
      <RichText :html="content.bodytext" class="copy" />
    </div>
  </div>
</template>

<style scoped>
.copy { max-width: var(--measure); }
.text-media { display: grid; gap: 1.75rem; }
.text-media--below .pictures { order: 2; }
.pictures { display: grid; gap: 1rem; }
figure { margin: 0; }
img { width: 100%; border-radius: 4px; }
figcaption { margin-top: 0.5rem; font-size: var(--step--1); opacity: 0.85; }
@media (min-width: 62rem) {
  .text-media--right, .text-media--left { grid-template-columns: 1fr 1fr; gap: 4rem; align-items: center; }
  .text-media--right .pictures { order: 2; }
}
</style>
