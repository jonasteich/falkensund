<script setup lang="ts">
import type { FormElement } from '#shared/forms'
import { isEnabled } from '#shared/forms'

interface FormState {
  id: string
  api: { status: string | null, errors: Record<string, string | string[]> | [] | null, actionAfterSuccess: unknown, page: { current: number, nextPage: number | null, pages: number } }
  i18n: { submitButtonLabel?: string, nextButtonLabel?: string }
  elements: FormElement[]
}
type Content = { header?: string, link: { href: string }, form: FormState }
const props = defineProps<{ headerHidden?: boolean, content: Content }>()
const { t } = useLanguage()
const submit = usePluginSubmit()

const form = shallowRef(props.content.form)
const action = ref(props.content.link.href)
const values = ref<Record<string, unknown>>(initialValues(props.content.form))
const state = ref<'idle' | 'sending' | 'invalid' | 'failed' | 'done'>('idle')
const attempt = ref(0)

const fields = computed(() => form.value.elements.filter((element) => !['Hidden', 'Honeypot'].includes(element.type)))
const visible = computed(() => fields.value.filter((element) => isEnabled(element, values.value)))
const page = computed(() => form.value.api.page)
const errorsOf = (element: FormElement): string | null => {
  const errors = form.value.api.errors
  const own = errors && !Array.isArray(errors) ? errors[element.identifier] : null
  return own ? [own].flat().join(' ') : null
}
const options = (element: FormElement) => Object.entries(settings(element).options ?? {})
const settings = (element: FormElement) => (Array.isArray(element.properties) ? {} : element.properties)
const isRequired = (element: FormElement) => element.validators?.some((validator) => validator.identifier === 'NotEmpty') ?? false
const inputType = (element: FormElement) => ({ Email: 'email', Telephone: 'tel', Date: 'date', Number: 'number', Url: 'url' })[element.type] ?? 'text'
const nativeAttributes = (element: FormElement) => {
  const { autocomplete, maxlength } = settings(element).fluidAdditionalAttributes ?? {}
  return { autocomplete, maxlength }
}

function initialValues(state: FormState) {
  return Object.fromEntries(state.elements.map((element) => [element.identifier, element.value ?? element.defaultValue ?? '']))
}

async function send() {
  if (state.value === 'sending') return
  state.value = 'sending'
  const body: Record<string, string> = {}
  for (const element of form.value.elements) {
    if (element.type === 'Honeypot') body[element.name] = ''
    else if (element.type === 'Hidden') body[element.name] = String(element.defaultValue ?? '')
    else if (isEnabled(element, values.value)) {
      const value = values.value[element.identifier]
      body[element.name] = typeof value === 'boolean' ? (value ? '1' : '') : String(value ?? '')
    }
  }
  const { status, result } = await submit<Content>('form_formframework', action.value, body)
  attempt.value++
  if (status >= 400 || !result?.form) {
    state.value = 'failed'
    return
  }
  const step = page.value.current
  const wasLast = page.value.nextPage === null
  form.value = result.form
  if (result.link?.href) action.value = result.link.href
  const isInvalid = result.form.api.status === 'failure' || (result.form.api.errors !== null && Object.keys(result.form.api.errors).length > 0)
  // "success" only means that a step was accepted. After the last one the first step comes back, together with the thanks.
  if (!isInvalid && wasLast) {
    state.value = 'done'
    return
  }
  // Keep what was typed: the answer to an invalid step does not repeat every value.
  values.value = { ...initialValues(result.form), ...(isInvalid ? Object.fromEntries(fields.value.map((element) => [element.identifier, values.value[element.identifier] ?? ''])) : {}) }
  state.value = isInvalid ? 'invalid' : 'idle'
  if (!isInvalid && result.form.api.page.current !== step) {
    await nextTick()
    heading.value?.focus()
  }
}
const heading = useTemplateRef<HTMLElement>('heading')
const doneText = computed(() => {
  const after = form.value.api.actionAfterSuccess as { message?: string } | null
  return typeof after?.message === 'string' ? after.message : null
})
</script>

<template>
  <ElementHead v-if="content.header" :header="content.header" :hidden="headerHidden" />
  <StatusMessage v-if="state === 'done'" tone="ok" focus>
    <h3>{{ t('formDone') }}</h3>
    <RichText v-if="doneText" :html="doneText" />
  </StatusMessage>
  <form v-else class="form" novalidate @submit.prevent="send">
    <p v-if="page.pages > 1" ref="heading" class="step" tabindex="-1">{{ t('step', { a: page.current + 1, b: page.pages }) }}</p>
    <StatusMessage v-if="state === 'invalid' || state === 'failed'" :key="attempt" tone="error" focus>{{ t(state === 'invalid' ? 'formErrors' : 'formFailed') }}</StatusMessage>
    <p class="muted">{{ t('requiredHint') }}</p>
    <template v-for="element in visible" :key="element.identifier">
      <div v-if="element.type === 'Checkbox'">
        <label class="check">
          <input type="checkbox" :checked="Boolean(values[element.identifier])" :required="isRequired(element)" :aria-invalid="errorsOf(element) ? true : undefined" @change="values[element.identifier] = ($event.target as HTMLInputElement).checked">
          <span>{{ element.label }}<template v-if="isRequired(element)"> *</template></span>
        </label>
        <p v-if="errorsOf(element)" class="field-error">{{ errorsOf(element) }}</p>
      </div>
      <fieldset v-else-if="element.type === 'RadioButton'">
        <legend>{{ element.label }}<template v-if="isRequired(element)"> *</template></legend>
        <label v-for="[value, label] in options(element)" :key="value" class="check"><input v-model="values[element.identifier]" type="radio" :name="element.name" :value="value"><span>{{ label }}</span></label>
        <p v-if="errorsOf(element)" class="field-error">{{ errorsOf(element) }}</p>
      </fieldset>
      <p v-else-if="element.type === 'StaticText'">{{ settings(element).text }}</p>
      <FormField v-else v-slot="{ attrs }" :label="element.label" :required="isRequired(element)" :hint="settings(element).elementDescription" :error="errorsOf(element)">
        <select v-if="element.type === 'SingleSelect'" v-model="values[element.identifier]" v-bind="attrs">
          <option value="">{{ settings(element).prependOptionLabel }}</option>
          <option v-for="[value, label] in options(element)" :key="value" :value="value">{{ label }}</option>
        </select>
        <textarea v-else-if="element.type === 'Textarea'" v-model="(values[element.identifier] as string)" v-bind="{ ...attrs, ...nativeAttributes(element) }" />
        <input v-else v-model="values[element.identifier]" v-bind="{ ...attrs, ...nativeAttributes(element) }" :type="inputType(element)">
      </FormField>
    </template>
    <button class="button" type="submit" :disabled="state === 'sending'">{{ page.current + 1 < page.pages ? t('next') : form.i18n.submitButtonLabel || t('send') }}</button>
  </form>
</template>

<style scoped>
.form { display: grid; gap: 1.4rem; max-width: 40rem; }
.form > .button { justify-self: start; }
.step { font: 600 var(--step-1)/1.2 var(--display); }
fieldset { display: grid; gap: 0.6rem; margin: 0; padding: 0; border: 0; }
legend { margin-bottom: 0.4rem; font-weight: 650; }
</style>
