<script setup lang="ts">
import type { CampaignProperties, CmsPage, Link } from '#shared/cms'

const props = defineProps<{ page: CmsPage, properties: CampaignProperties, ended: boolean, stage?: { ctaLabel: string, ctaLink: Link | null } }>()
const { t, number } = useLanguage()
const image = computed(() => props.page.media[0])
const share = computed(() => (props.properties.goalTarget > 0 ? Math.min(100, Math.round((props.properties.goalCurrent / props.properties.goalTarget) * 100)) : 0))
const daysLeft = computed(() => (props.properties.campaignEnd ? Math.max(0, Math.ceil((Date.parse(props.properties.campaignEnd) - Date.now()) / 86_400_000)) : null))
</script>

<template>
  <header class="campaign" :data-theme-variant="properties.theme">
    <div class="wrap text">
      <p v-if="page.subtitle" class="label">{{ page.subtitle }}</p>
      <h1>{{ page.title }}</h1>
      <p v-if="properties.claim" class="claim">{{ properties.claim }}</p>
      <!-- The goal is a pipe that fills up -->
      <div v-if="properties.goalTarget > 0" class="goal">
        <div class="pipe" role="img" :aria-label="t('goal', { a: number(properties.goalCurrent), b: number(properties.goalTarget), unit: properties.goalUnit })"><span :style="{ width: `${share}%` }" /></div>
        <p><strong>{{ number(properties.goalCurrent) }}</strong> {{ t('goal', { a: '', b: number(properties.goalTarget), unit: properties.goalUnit }).trim() }}</p>
      </div>
      <p v-if="!ended && stage?.ctaLink"><SmartLink :to="stage.ctaLink" class="button">{{ stage.ctaLabel || stage.ctaLink.text }}</SmartLink></p>
      <p v-if="!ended && daysLeft !== null" class="days">{{ t('campaignEnds', { n: daysLeft }) }}<template v-if="properties.hashtag"> · #{{ properties.hashtag.replace(/^#/, '') }}</template></p>
    </div>
    <ResponsiveImage v-if="image" :image="image" eager class="picture" />
  </header>
  <section v-if="ended" class="wrap region result">
    <h2>{{ t('campaignEnded') }}</h2>
    <RichText :html="properties.endedText" class="lead" />
    <SmartLink v-if="properties.successor" :to="properties.successor" class="button">{{ properties.successor.text }}</SmartLink>
  </section>
</template>

<style scoped>
.campaign { --back: var(--signal); --front: #06292b; background: var(--back); color: var(--front); }
.campaign[data-theme-variant='tide'] { --back: #1c5fa8; --front: #fff; }
.campaign[data-theme-variant='night'] { --back: #06292b; --front: #fff; }
.text { padding-block: clamp(2.5rem, 6vw, 5rem); }
.text > * + * { margin-top: 1.1rem; }
.label { font-weight: 700; }
.claim { font: 500 var(--step-2)/1.25 var(--display); max-width: 34rem; }
.pipe { max-width: 44rem; height: 2rem; padding: 6px; border: 4px solid currentColor; border-radius: 999px; }
.pipe span { display: block; height: 100%; min-width: 1rem; border-radius: 999px; background: currentColor; }
[data-theme-variant='tide'] .button, [data-theme-variant='night'] .button { border-color: #fff; background: #fff; color: #06292b; }
.goal { margin-top: 2rem; }
.goal p { margin-top: 0.5rem; }
.goal strong { font: 600 var(--step-2)/1 var(--display); }
.picture { width: 100%; height: clamp(14rem, 38vw, 34rem); object-fit: cover; object-position: 50% 65%; }
.result > * + * { margin-top: 1.25rem; }
</style>
