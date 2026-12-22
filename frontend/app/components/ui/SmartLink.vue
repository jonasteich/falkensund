<script setup lang="ts">
import type { Link } from '#shared/cms'

/** Internal pages use the router. Files, mail addresses, phone numbers and other websites are plain links. */
const props = defineProps<{ to: Link | string | null | undefined }>()
const href = computed(() => (typeof props.to === 'string' ? props.to : props.to?.href) ?? '')
const isPage = computed(() => /^\/(?!\/|fileadmin\/|_assets\/|_cms|_api)/.test(href.value) || href.value.startsWith('#'))
const target = computed(() => (typeof props.to === 'object' && props.to?.target) || undefined)
</script>

<template>
  <NuxtLink v-if="isPage" :to="href"><slot /></NuxtLink>
  <a v-else-if="href" :href="href" :target="target" :rel="target ? 'noopener' : undefined"><slot /></a>
  <span v-else><slot /></span>
</template>
