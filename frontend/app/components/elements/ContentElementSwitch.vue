<script setup lang="ts">
import type { Component } from 'vue'
import type { ContentElement } from '#shared/cms'
import * as elements from './registry'

/** Maps the CType to its component. Full-bleed elements bring their own width. */
const props = defineProps<{ element: ContentElement, nested?: boolean, narrow?: boolean }>()
const entry = computed(() => (elements.registry as Record<string, { component: Component, bleed?: boolean }>)[props.element.type])
const isHidden = computed(() => props.element.content.headerLayout === 100)
if (import.meta.dev && !entry.value) console.warn(`No component for content element "${props.element.type}"`)
</script>

<template>
  <section
    v-if="entry" :id="`c${element.id}`"
    :class="['element', { wrap: !nested && !entry.bleed, narrow: narrow && !entry.bleed }]" :data-type="element.type"
  >
    <component :is="entry.component" :content="element.content" v-bind="isHidden ? { headerHidden: true } : {}" />
  </section>
</template>

<style scoped>
.narrow > :deep(:is(.rich, .element-head, blockquote, .text-media)) { max-width: var(--measure); }
</style>
