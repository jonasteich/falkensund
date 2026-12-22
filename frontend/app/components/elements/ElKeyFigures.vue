<script setup lang="ts">
/** Drawn like the marker plates on German house walls that tell where a pipe runs (DIN 4067): letter, line, number. */
defineProps<{ headerHidden?: boolean, content: { header: string, figures: { id: number, value: string, unit: string, label: string, trend: 'none' | 'up' | 'down' }[] } }>()
const colours = ['water', 'power', 'heat', 'fiber', 'gas']
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden" />
  <dl>
    <div v-for="(figure, index) in content.figures" :key="figure.id" :data-colour="colours[index % colours.length]">
      <dt>{{ figure.label }}</dt>
      <dd><span class="value">{{ figure.value }}</span> <span v-if="figure.unit" class="unit">{{ figure.unit }}</span>
        <svg v-if="figure.trend !== 'none'" viewBox="0 0 20 20" aria-hidden="true"><path :d="figure.trend === 'up' ? 'M4 14 10 6l6 8' : 'M4 6l6 8 6-8'" fill="none" stroke="currentColor" stroke-width="3" /></svg>
      </dd>
    </div>
  </dl>
</template>

<style scoped>
dl { display: grid; grid-template-columns: repeat(auto-fit, minmax(13.5rem, 1fr)); gap: 1.25rem; margin: 0; }
dl > div { --plate: var(--water); --on: #fff; display: flex; flex-direction: column-reverse; justify-content: space-between; min-height: 11rem; padding: 1rem 1.2rem; border-radius: 10px; background: var(--plate); color: var(--on); box-shadow: inset 0 0 0 4px var(--plate), inset 0 0 0 7px var(--on); padding: 1.35rem 1.5rem; }
[data-colour='water'] { --plate: #1c5fa8 !important; }
[data-colour='power'] { --plate: var(--power) !important; --on: #06292b !important; }
[data-colour='heat'] { --plate: #b93a1e !important; }
[data-colour='fiber'] { --plate: #6b3fb5 !important; }
[data-colour='gas'] { --plate: var(--gas) !important; --on: #06292b !important; }
dt { padding-top: 0.6rem; border-top: 3px solid currentColor; font-weight: 650; line-height: 1.35; }
dd { margin: 0 0 1rem; font-family: var(--display); }
.value { font-size: 3.4rem; font-weight: 600; line-height: 1; }
.unit { font-size: 1.5rem; font-weight: 500; }
svg { display: inline-block; width: 1.5rem; height: 1.5rem; }
</style>
