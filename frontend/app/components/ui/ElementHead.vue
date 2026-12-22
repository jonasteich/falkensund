<script setup lang="ts">
const props = defineProps<{ header?: string | null, subheader?: string | null, intro?: string | null, hidden?: boolean }>()
// Editors often repeat the page title in the first element. Seen once is enough.
const pageTitle = inject<Ref<string | null | undefined>>('pageTitle', ref(null))
const title = computed(() => (props.header === pageTitle.value ? null : props.header))
</script>

<template>
  <header v-if="title || subheader || intro || $slots.default" :class="hidden ? 'visually-hidden' : 'element-head'">
    <h2 v-if="title">{{ title }}</h2>
    <p v-if="subheader" class="lead">{{ subheader }}</p>
    <p v-if="intro" class="lead">{{ intro }}</p>
    <slot />
  </header>
</template>
