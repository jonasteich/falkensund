<script setup lang="ts">
import type { Person } from '#shared/cms'

defineProps<{ headerHidden?: boolean, content: { header: string, intro: string | null, persons: Person[] } }>()
</script>

<template>
  <ElementHead :header="content.header" :intro="content.intro" :hidden="headerHidden" />
  <ul class="plain-list"><li v-for="person in content.persons" :key="person.id"><PersonCard :person="person" /></li></ul>
</template>

<style scoped>
ul { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 21rem), 1fr)); gap: 2rem; }
</style>
