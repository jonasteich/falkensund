<script setup lang="ts">
/** HTML from the rich text editor: TYPO3 sanitises it (lib.parseFunc_RTE), here only links get the router. */
defineProps<{ html: string | null | undefined }>()

function navigate(event: MouseEvent) {
  const link = (event.target as Element).closest('a')
  const href = link?.getAttribute('href') ?? ''
  if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
  if (link.target || !/^\/(?!\/|fileadmin\/|_assets\/)/.test(href)) return
  event.preventDefault()
  void navigateTo(href)
}
</script>

<template>
  <!-- eslint-disable-next-line vue/no-v-html -->
  <div v-if="html" class="rich" @click="navigate" v-html="html" />
</template>
