<script setup lang="ts">
const props = defineProps<{ headerHidden?: boolean, content: { header: string, text: string | null, source: string, chartType: 'donut' | 'bar', unit: string, slices: { id: number, label: string, amount: number }[] } }>()
const { number } = useLanguage()
const total = computed(() => props.content.slices.reduce((sum, slice) => sum + slice.amount, 0))
const max = computed(() => (props.content.unit === '%' ? 100 : Math.max(...props.content.slices.map((slice) => slice.amount), 1)))

// Donut: circumference 100, so a share is its own dash length. The gap keeps neighbours apart without relying on hue.
const segments = computed(() => {
  let offset = 0
  return props.content.slices.map((slice, index) => {
    const share = total.value > 0 ? (slice.amount / total.value) * 100 : 0
    const segment = { ...slice, index, dash: `${Math.max(share - 0.8, 0.2)} 100`, offset: -offset }
    offset += share
    return segment
  })
})
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden"><p v-if="content.text" class="lead">{{ content.text }}</p></ElementHead>
  <div v-if="content.chartType === 'donut'" class="donut">
    <svg viewBox="0 0 42 42" aria-hidden="true">
      <circle v-for="segment in segments" :key="segment.id" cx="21" cy="21" r="15.9155" fill="none" :stroke="`var(--series-${segment.index + 1})`" stroke-width="7" :stroke-dasharray="segment.dash" :stroke-dashoffset="segment.offset" transform="rotate(-90 21 21)" />
    </svg>
    <ul class="plain-list">
      <li v-for="segment in segments" :key="segment.id"><i :style="{ background: `var(--series-${segment.index + 1})` }" />{{ segment.label }} <strong>{{ number(segment.amount) }} {{ content.unit }}</strong></li>
    </ul>
  </div>
  <ul v-else class="plain-list bars">
    <li v-for="slice in content.slices" :key="slice.id">
      <span>{{ slice.label }}</span>
      <span class="track"><span :style="{ width: `${(slice.amount / max) * 100}%` }" /></span>
      <strong>{{ number(slice.amount) }} {{ content.unit }}</strong>
    </li>
  </ul>
  <p v-if="content.source" class="muted source">{{ content.source }}</p>
</template>

<style scoped>
.donut, .bars { --series-1: #0b6b6b; --series-2: #e8a200; --series-3: #2f7fd8; --series-4: #e8502f; --series-5: #8a5ad6; --series-6: #06292b; --series-7: #6b8f8b; --series-8: #a14a2a; }
.donut { display: flex; flex-wrap: wrap; align-items: center; gap: 2rem 4rem; }
.donut svg { width: min(100%, 19rem); }
.donut ul { display: grid; gap: 0.6rem; }
.donut li { display: flex; align-items: center; gap: 0.75rem; }
.donut strong { margin-left: auto; padding-left: 1.5rem; }
i { width: 1.1rem; height: 1.1rem; border-radius: 50%; }
.bars { display: grid; gap: 1.1rem; max-width: 52rem; }
.bars li { display: grid; grid-template-columns: 1fr auto; gap: 0.35rem 1rem; }
.track { grid-column: 1 / -1; grid-row: 2; height: 1.1rem; border-radius: 999px; background: var(--mint); }
.track span { display: block; height: 100%; min-width: 1.1rem; border-radius: 999px; background: var(--petrol); }
strong { font-variant-numeric: tabular-nums; }
.source { margin-top: 1.25rem; font-size: var(--step--1); }
</style>
