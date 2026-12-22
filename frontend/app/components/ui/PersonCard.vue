<script setup lang="ts">
import type { Person } from '#shared/cms'

defineProps<{ person: Person }>()
</script>

<template>
  <div class="person">
    <ResponsiveImage v-if="person.image" :image="person.image" sizes="7rem" />
    <div>
      <p class="name">{{ person.name }}</p>
      <p v-if="person.role">{{ person.role }}</p>
      <p v-if="person.phone"><a :href="`tel:${person.phone.replace(/[^\d+]/g, '')}`">{{ person.phone }}</a></p>
      <p v-if="person.email"><a :href="`mailto:${person.email}`">{{ person.email }}</a></p>
    </div>
  </div>
</template>

<style scoped>
.person { display: flex; gap: 1.25rem; align-items: center; }
img { width: 7rem; height: 7rem; object-fit: cover; border-radius: 50%; }
.name { font: 600 var(--step-1)/1.2 var(--display); }
a { overflow-wrap: anywhere; }
</style>
