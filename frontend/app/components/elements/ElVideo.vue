<script setup lang="ts">
import type { ImageFile } from '#shared/cms'

const props = defineProps<{ headerHidden?: boolean, content: { header: string, video: { url: string, mimeType: string, title: string | null } | null, poster: ImageFile | null, transcript: string | null } }>()
const { t } = useLanguage()
const loaded = ref(false)
/** Privacy: the frame of the provider is created after a click only. */
const frame = computed(() => {
  const url = props.content.video?.url ?? ''
  const youtube = /(?:v=|youtu\.be\/|embed\/)([\w-]{11})/.exec(url)?.[1]
  if (youtube) return `https://www.youtube-nocookie.com/embed/${youtube}?autoplay=1`
  const vimeo = /vimeo\.com\/(?:video\/)?(\d+)/.exec(url)?.[1]
  return vimeo ? `https://player.vimeo.com/video/${vimeo}?autoplay=1&dnt=1` : null
})
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden" />
  <div v-if="content.video" class="video">
    <video v-if="!frame" controls preload="none" :poster="content.poster?.url" :src="content.video.url" />
    <iframe v-else-if="loaded" :src="frame" :title="content.video.title || content.header" allow="autoplay; fullscreen" allowfullscreen />
    <button v-else type="button" @click="loaded = true">
      <ResponsiveImage v-if="content.poster" :image="content.poster" />
      <span class="call"><span class="button button--signal">{{ t('loadVideo') }}</span><small>{{ t('videoNotice') }}</small></span>
    </button>
  </div>
  <details v-if="content.transcript"><summary>{{ t('transcript') }}</summary><RichText :html="content.transcript" /></details>
</template>

<style scoped>
.video { position: relative; aspect-ratio: 16 / 9; max-width: 60rem; overflow: hidden; border-radius: 4px; background: var(--ink); }
video, iframe, button, img { width: 100%; height: 100%; border: 0; object-fit: cover; }
button { position: relative; padding: 0; background: var(--ink); color: #fff; }
.call { position: absolute; inset: 0; display: grid; place-content: center; justify-items: center; gap: 0.75rem; padding: 1rem; background: rgb(6 41 43 / 55%); }
details { max-width: 60rem; margin-top: 1rem; }
summary { font-weight: 700; cursor: pointer; }
</style>
