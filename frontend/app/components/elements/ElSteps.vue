<script setup lang="ts">
import type { Link } from '#shared/cms'

defineProps<{ headerHidden?: boolean, content: { header: string, intro: string | null, steps: { id: number, title: string, text: string, link: Link | null }[] } }>()
const { t } = useLanguage()
</script>

<template>
  <ElementHead :header="content.header" :intro="content.intro" :hidden="headerHidden" />
  <ol class="plain-list">
    <li v-for="step in content.steps" :key="step.id">
      <h3>{{ step.title }}</h3>
      <RichText :html="step.text" />
      <p v-if="step.link"><SmartLink :to="step.link">{{ step.link.text || t('readMore') }}</SmartLink></p>
    </li>
  </ol>
</template>

<style scoped>
/* A real sequence: numbered valves on one pipe */
ol { counter-reset: step; max-width: 46rem; }
li { counter-increment: step; position: relative; padding: 0 0 2.25rem 4.25rem; }
li::before { content: counter(step); position: absolute; z-index: 1; left: 0; top: -0.35rem; display: grid; place-items: center; width: 2.75rem; height: 2.75rem; border: 6px solid var(--petrol); border-radius: 50%; background: #fff; color: #06292b; font: 600 1.2rem/1 var(--display); }
li:not(:last-child)::after { content: ''; position: absolute; left: calc(1.375rem - var(--pipe) / 2); top: 0; bottom: 0; width: var(--pipe); background: var(--petrol); }
li:last-child { padding-bottom: 0; }
h3 + * { margin-top: 0.4rem; }
</style>
