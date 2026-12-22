<script setup lang="ts">
import type { Link } from '#shared/cms'

const props = defineProps<{ headerHidden?: boolean, content: { header: string, text: string | null, target: string, expiredText: string | null, ctaLabel: string, ctaLink: Link | null } }>()
const { t } = useLanguage()
// Same instant on server and client, otherwise hydration would find other digits.
const now = useState(`countdown:${props.content.target}`, () => Date.now())
const rest = computed(() => Math.max(0, Date.parse(props.content.target) - now.value))
const parts = computed(() => [
  { value: Math.floor(rest.value / 86_400_000), label: t('days') },
  { value: Math.floor(rest.value / 3_600_000) % 24, label: t('hours') },
  { value: Math.floor(rest.value / 60_000) % 60, label: t('minutes') },
])
let timer: ReturnType<typeof setInterval> | undefined
onMounted(() => {
  now.value = Date.now()
  timer = setInterval(() => (now.value = Date.now()), 10_000)
})
onUnmounted(() => clearInterval(timer))
</script>

<template>
  <ElementHead :header="content.header" :intro="rest > 0 ? content.text : content.expiredText" :hidden="headerHidden" />
  <dl v-if="rest > 0">
    <div v-for="part in parts" :key="part.label"><dt>{{ part.label }}</dt><dd>{{ part.value }}</dd></div>
  </dl>
  <p v-if="content.ctaLink"><SmartLink :to="content.ctaLink" class="button">{{ content.ctaLabel || content.ctaLink.text }}</SmartLink></p>
</template>

<style scoped>
dl { display: flex; flex-wrap: wrap; gap: 1rem clamp(1.5rem, 5vw, 4rem); margin: 0 0 1.5rem; }
dl > div { display: flex; flex-direction: column-reverse; }
dd { margin: 0; font: 600 clamp(3.5rem, 9vw, 7rem)/0.95 var(--display); color: var(--petrol); font-variant-numeric: tabular-nums; }
</style>
