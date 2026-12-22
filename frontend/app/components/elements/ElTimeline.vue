<script setup lang="ts">
defineProps<{ headerHidden?: boolean, content: { header: string, intro: string | null, milestones: { id: number, period: string, title: string, text: string, state: 'done' | 'current' | 'planned' }[] } }>()
const { t } = useLanguage()
</script>

<template>
  <ElementHead :header="content.header" :intro="content.intro" :hidden="headerHidden" />
  <ol class="plain-list">
    <li v-for="milestone in content.milestones" :key="milestone.id" :data-state="milestone.state">
      <p class="period">{{ milestone.period }} <span class="state">{{ t(milestone.state) }}</span></p>
      <h3>{{ milestone.title }}</h3>
      <p>{{ milestone.text }}</p>
    </li>
  </ol>
</template>

<style scoped>
ol { display: grid; }
li { position: relative; padding: 0 0 2.5rem 3rem; }
li::before { content: ''; position: absolute; left: 0; top: 0.2rem; z-index: 1; width: 1.6rem; height: 1.6rem; border: 6px solid var(--heat); border-radius: 50%; background: var(--paper); }
li::after { content: ''; position: absolute; left: calc(0.8rem - var(--pipe) / 2); top: 1rem; bottom: -0.5rem; width: var(--pipe); background: var(--heat); }
li:last-child::after { display: none; }
[data-state='done']::before { background: var(--heat); }
/* Not built yet */
[data-state='planned']::before { border-style: dashed; border-width: 3px; }
[data-state='planned']::after, [data-state='current']::after { background: repeating-linear-gradient(var(--heat) 0 10px, transparent 10px 18px); }
.period { font: 600 var(--step-1)/1.3 var(--display); }
.state { margin-left: 0.4rem; font: 400 var(--step--1)/1 var(--text); }
h3 { margin-block: 0.25rem 0.35rem; }
@media (min-width: 62rem) {
  ol { grid-auto-flow: column; grid-auto-columns: 1fr; }
  li { padding: 2.75rem 1.75rem 0 0; }
  li::before { top: 0; }
  li::after { left: 1rem; right: -0.5rem; top: calc(0.8rem - var(--pipe) / 2); bottom: auto; width: auto; height: var(--pipe); }
  [data-state='planned']::after, [data-state='current']::after { background: repeating-linear-gradient(90deg, var(--heat) 0 10px, transparent 10px 18px); }
}
</style>
