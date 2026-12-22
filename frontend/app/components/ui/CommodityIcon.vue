<script setup lang="ts">
/** The pipe of a commodity: a node on its line, with the letter used on German marker posts next to it. */
const props = defineProps<{ name: string }>()
const PATHS: Record<string, string> = {
  power: 'M13 3 6 13h5l-1 8 8-11h-5z',
  gas: 'M12 3c1 4 5 6 5 11a5 5 0 0 1-10 0c0-2 1-3 2-4 0 2 1 3 2 3 1-3-1-6 1-10z',
  water: 'M12 3c4 5 6 8 6 11a6 6 0 0 1-12 0c0-3 2-6 6-11z',
  heat: 'M7 21c-2-3 2-5 0-9s2-5 0-9M12 21c-2-3 2-5 0-9s2-5 0-9M17 21c-2-3 2-5 0-9s2-5 0-9',
  solar: 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2',
  mobility: 'M4 16v-4l2-5h9l4 5v4zM7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM16 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM4 12h15',
  fiber: 'M3 12h6M15 12h6M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6zM12 3v6M12 15v6',
  pool: 'M3 15c2-2 4-2 6 0s4 2 6 0 4-2 6 0M3 20c2-2 4-2 6 0s4 2 6 0 4-2 6 0M8 13V5a2 2 0 0 1 4 0M16 13V5a2 2 0 0 1 4 0M8 9h8',
  service: 'M4 5h16v11H10l-4 4v-4H4z',
}
const path = computed(() => PATHS[props.name])
const filled = computed(() => ['power', 'gas', 'water'].includes(props.name))
</script>

<template>
  <svg v-if="path" class="commodity" :data-commodity="name" viewBox="0 0 24 24" aria-hidden="true">
    <path :d="path" :fill="filled ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
  </svg>
</template>

<style>
.commodity { width: 2.75rem; height: 2.75rem; padding: 0.5rem; flex: none; border: 5px solid var(--petrol); border-radius: 50%; background: #fff; color: #06292b; }
.commodity[data-commodity='power'], .commodity[data-commodity='solar'] { border-color: var(--power); }
.commodity[data-commodity='gas'], .commodity[data-commodity='mobility'] { border-color: var(--gas); }
.commodity[data-commodity='water'], .commodity[data-commodity='pool'] { border-color: var(--water); }
.commodity[data-commodity='heat'] { border-color: var(--heat); }
.commodity[data-commodity='fiber'] { border-color: var(--fiber); }
</style>
