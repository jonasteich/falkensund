<script setup lang="ts">
import type { ImageFile, Link } from '#shared/cms'

const props = defineProps<{ content: {
  header: string, eyebrow: string, text: string | null, image: ImageFile | null, variant: 'split' | 'full' | 'compact', showOutages: boolean
  ctaLabel: string, ctaLink: Link | null, cta2Label: string, cta2Link: Link | null
} }>()
// The first stage of a page carries its h1. Editors can only place it in the "stage" area.
const actions = computed(() => [
  { link: props.content.ctaLink, label: props.content.ctaLabel },
  { link: props.content.cta2Link, label: props.content.cta2Label },
].filter((action) => action.link))
</script>

<template>
  <div :class="['stage', `stage--${content.variant}`]">
    <div class="wrap stage-text">
      <div class="title">
        <p v-if="content.eyebrow" class="eyebrow">{{ content.eyebrow }}</p>
        <h1>{{ content.header }}</h1>
      </div>
      <div v-if="content.text || actions.length || content.showOutages" class="aside">
        <RichText :html="content.text" class="lead" />
        <p v-if="actions.length" class="actions">
          <SmartLink v-for="(action, index) in actions" :key="index" :to="action.link" :class="['button', { 'button--signal': index === 0, 'button--quiet': index > 0 }]">{{ action.label || action.link?.text }}</SmartLink>
        </p>
        <OutageStatus v-if="content.showOutages" />
      </div>
    </div>
    <ResponsiveImage v-if="content.image" :image="content.image" eager class="stage-image" :sizes="content.variant === 'split' ? '(min-width: 62rem) 50vw, 100vw' : '100vw'" />
  </div>
</template>

<style scoped>
.stage { background: var(--mint); }
.stage-text { display: grid; gap: 1.5rem; padding-block: clamp(2rem, 5vw, 4.25rem) clamp(1.75rem, 3.5vw, 3rem); }
.eyebrow { margin-bottom: 0.9rem; font-weight: 700; }
.aside { display: grid; gap: 1.4rem; align-content: end; }
.actions { display: flex; flex-wrap: wrap; gap: 0.75rem; }
.stage-image { width: 100%; object-fit: cover; }
.stage--compact { background: var(--mint-light); }
.stage--compact h1 { font-size: clamp(2.2rem, 1.6rem + 2.4vw, 3.6rem); }
.stage--full .stage-image { height: clamp(16rem, 46vw, 42rem); object-position: 50% 60%; }
@media (min-width: 62rem) {
  .stage--full .stage-text { grid-template-columns: 7fr 5fr; gap: 4rem; align-items: end; }
  .stage--compact .stage-text { grid-template-columns: 7fr 5fr; gap: 4rem; align-items: end; }
  .stage--split { display: grid; grid-template-columns: 1fr 1fr; }
  .stage--split .stage-text { width: auto; margin: 0; padding-left: max(var(--gutter), (100vw - var(--wide)) / 2); padding-right: 4rem; align-content: center; }
  .stage--split .stage-image { height: 100%; min-height: 32rem; }
}
</style>
