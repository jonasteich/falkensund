<script setup lang="ts">
/** Announced by screen readers and focused after sending a form, so nobody has to look for the result. */
const props = withDefaults(defineProps<{ tone?: 'ok' | 'error' | 'info', focus?: boolean }>(), { tone: 'info' })
const element = useTemplateRef<HTMLElement>('element')
onMounted(() => {
  if (props.focus) element.value?.focus()
})
</script>

<template>
  <div ref="element" :class="['message', `message--${tone}`]" :role="tone === 'error' ? 'alert' : 'status'" tabindex="-1"><slot /></div>
</template>

<style scoped>
.message { padding: 1rem 1.25rem; border: 2px solid var(--petrol); border-radius: 6px; background: var(--mint-light); color: #06292b; }
.message--ok { border-color: var(--ok); background: #e7f3ea; }
.message--error { border-color: var(--alarm); background: var(--alarm-light); }
.message > :deep(* + *) { margin-top: 0.5rem; }
.message :deep(a) { color: #06292b; }
</style>
