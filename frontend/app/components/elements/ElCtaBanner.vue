<script setup lang="ts">
import type { Link } from '#shared/cms'

defineProps<{ content: { header: string, text: string | null, ctaLabel: string, ctaLink: Link | null, cta2Label: string, cta2Link: Link | null, tone: string } }>()
</script>

<template>
  <div :class="['banner', content.tone === 'petrol' && 'ground']" :data-tone="content.tone">
    <div class="wrap inner">
      <div><h2>{{ content.header }}</h2><RichText :html="content.text" class="lead" /></div>
      <p class="actions">
        <SmartLink v-if="content.ctaLink" :to="content.ctaLink" :class="['button', content.tone === 'petrol' && 'button--signal']">{{ content.ctaLabel || content.ctaLink.text }}</SmartLink>
        <SmartLink v-if="content.cta2Link" :to="content.cta2Link" class="button button--quiet">{{ content.cta2Label || content.cta2Link.text }}</SmartLink>
      </p>
    </div>
  </div>
</template>

<style scoped>
.banner { padding-block: clamp(2.5rem, 5vw, 4rem); }
.banner[data-tone='light'] { background: var(--mint); }
.banner[data-tone='signal'] { background: var(--signal); color: #06292b; }
.inner { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1.75rem 4rem; }
.inner > div { max-width: 40rem; }
.lead { margin-top: 0.75rem; }
.actions { display: flex; flex-wrap: wrap; gap: 0.75rem; }
</style>
