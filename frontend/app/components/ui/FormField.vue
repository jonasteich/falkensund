<script setup lang="ts">
/** Label, hint and error belong to the control: the slot gets the ids to connect them. */
defineProps<{ label: string, required?: boolean, hint?: string | null, error?: string | null }>()
const id = useId()
</script>

<template>
  <div class="field">
    <label :for="id">{{ label }}<span v-if="required" aria-hidden="true"> *</span></label>
    <p v-if="hint" :id="`${id}-hint`" class="field-hint">{{ hint }}</p>
    <slot :attrs="{ id, 'required': required || undefined, 'aria-invalid': error ? true : undefined, 'aria-describedby': [hint && `${id}-hint`, error && `${id}-error`].filter(Boolean).join(' ') || undefined }" />
    <p v-if="error" :id="`${id}-error`" class="field-error">{{ error }}</p>
  </div>
</template>
