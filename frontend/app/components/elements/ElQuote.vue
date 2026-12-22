<script setup lang="ts">
import type { Person } from '#shared/cms'

defineProps<{ content: { quote: string, person: Person | null, source: string } }>()
</script>

<template>
  <figure>
    <blockquote>{{ content.quote }}</blockquote>
    <figcaption>
      <ResponsiveImage v-if="content.person?.image" :image="content.person.image" sizes="4rem" />
      <span><strong>{{ content.person?.name ?? content.source }}</strong><template v-if="content.person">, {{ content.person.role }}</template></span>
    </figcaption>
  </figure>
</template>

<style scoped>
figure { max-width: 52rem; margin: 0; padding-left: 1.75rem; border-left: var(--pipe) solid var(--signal); }
blockquote { margin: 0; font: 500 var(--step-3)/1.2 var(--display); quotes: auto; text-wrap: balance; }
blockquote::before { content: open-quote; }
blockquote::after { content: close-quote; }
figcaption { display: flex; align-items: center; gap: 1rem; margin-top: 1.25rem; }
img { width: 4rem; height: 4rem; border-radius: 50%; object-fit: cover; }
</style>
