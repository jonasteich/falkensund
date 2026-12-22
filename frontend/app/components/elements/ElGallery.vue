<script setup lang="ts">
import type { ImageFile } from '#shared/cms'

const props = defineProps<{ headerHidden?: boolean, content: { header: string, images: ImageFile[] } }>()
const { t } = useLanguage()
const dialog = useTemplateRef<HTMLDialogElement>('dialog')
const index = ref(0)
const current = computed(() => props.content.images[index.value])

function open(position: number) {
  index.value = position
  dialog.value?.showModal()
}
function move(step: number) {
  index.value = (index.value + step + props.content.images.length) % props.content.images.length
}
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden" />
  <ul class="plain-list">
    <li v-for="(image, position) in content.images" :key="image.url">
      <button type="button" @click="open(position)">
        <ResponsiveImage :image="image" sizes="(min-width: 62rem) 26rem, 50vw" />
        <span class="visually-hidden">{{ t('enlarge') }}</span>
      </button>
    </li>
  </ul>
  <dialog ref="dialog" :aria-label="content.header || t('image', { a: index + 1, b: content.images.length })" @keydown.left="move(-1)" @keydown.right="move(1)" @click.self="dialog?.close()">
    <figure v-if="current">
      <ResponsiveImage :key="current.url" :image="current" eager sizes="90vw" />
      <figcaption aria-live="polite">{{ t('image', { a: index + 1, b: content.images.length }) }}<template v-if="current.description">. {{ current.description }}</template></figcaption>
    </figure>
    <div class="controls">
      <template v-if="content.images.length > 1">
        <button class="button" type="button" @click="move(-1)">{{ t('previousImage') }}</button>
        <button class="button" type="button" @click="move(1)">{{ t('nextImage') }}</button>
      </template>
      <button class="button button--signal" type="button" @click="dialog?.close()">{{ t('close') }}</button>
    </div>
  </dialog>
</template>

<style scoped>
ul { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 17rem), 1fr)); gap: 1rem; }
li button { display: block; width: 100%; padding: 0; border: 0; background: none; }
li img { width: 100%; aspect-ratio: 3 / 2; object-fit: cover; border-radius: 4px; }
li button:hover img { filter: brightness(1.08); }
dialog { width: min(94vw, 80rem); max-height: 94vh; padding: 1rem; border: 0; border-radius: 6px; background: var(--ink); color: #fff; }
dialog::backdrop { background: rgb(0 0 0 / 75%); }
figure { margin: 0; }
dialog img { width: 100%; max-height: 72vh; object-fit: contain; }
figcaption { padding-block: 0.75rem; }
.controls { display: flex; flex-wrap: wrap; gap: 0.75rem; }
.controls .button { border-color: #fff; }
.controls .button--signal { border-color: var(--signal); }
dialog :focus-visible { outline-color: #fff; box-shadow: none; }
</style>
