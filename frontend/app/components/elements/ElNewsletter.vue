<script setup lang="ts">
const props = defineProps<{ headerHidden?: boolean, content: { header: string, text: string | null, consentText: string } }>()
const { t } = useLanguage()
const api = useApi()
const route = useRoute()

const TOPICS = { 'magazine': 'topicMagazine', 'construction': 'topicConstruction', 'events': 'topicEvents', 'energy-saving': 'topicEnergySaving' } as const
const email = ref('')
const topics = ref<string[]>(['magazine'])
const privacyAccepted = ref(false)
const errors = ref<Record<string, string[]>>({})
const state = ref<'form' | 'sending' | 'sent' | 'failed' | 'token' | 'active' | 'stopped' | 'invalid'>('form')
const failure = ref('')
const attempt = ref(0)
const token = ref('')
const isActive = ref(false)

// The token sits in the fragment: it never reaches a server log or a referrer.
async function readToken() {
  token.value = /^#newsletter=([\w.-]+)$/.exec(route.hash)?.[1] ?? ''
  if (!token.value) return
  const { data } = await api<{ status: string }>(`newsletter/${token.value}`)
  isActive.value = data?.status === 'confirmed' || data?.status === 'active'
  state.value = data ? 'token' : 'invalid'
}
onMounted(readToken)
// The link may be opened while this page is already open: then only the fragment changes.
watch(() => route.hash, readToken)
async function answer(action: 'confirm' | 'unsubscribe') {
  const { data } = await api(`newsletter/${token.value}/${action}`, {})
  state.value = !data ? 'invalid' : action === 'confirm' ? 'active' : 'stopped'
}
async function subscribe() {
  if (state.value === 'sending') return
  state.value = 'sending'
  const { status, problem } = await api('newsletter', { email: email.value.trim(), topics: topics.value, privacyAccepted: privacyAccepted.value })
  attempt.value++
  errors.value = problem?.errors ?? {}
  if (!problem) state.value = 'sent'
  else {
    failure.value = status === 429 ? t('tooMany') : status === 422 ? t('formErrors') : t('formFailed')
    state.value = 'failed'
  }
}
</script>

<template>
  <div id="newsletter">
    <ElementHead :header="props.content.header" :hidden="headerHidden"><RichText :html="content.text" class="lead" /></ElementHead>
    <StatusMessage v-if="state === 'sent'" tone="ok" focus><strong>{{ t('checkMail') }}</strong><p>{{ t('newsletterCheckMail') }}</p></StatusMessage>
    <StatusMessage v-else-if="state === 'invalid'" tone="error" focus>{{ t('linkInvalid') }}</StatusMessage>
    <StatusMessage v-else-if="state === 'active'" tone="ok" focus>{{ t('newsletterActive') }}</StatusMessage>
    <StatusMessage v-else-if="state === 'stopped'" tone="ok" focus>{{ t('newsletterStopped') }}</StatusMessage>
    <StatusMessage v-else-if="state === 'token'" focus>
      <p>{{ isActive ? t('newsletterActive') : t('newsletterConfirmText') }}</p>
      <p class="row">
        <button v-if="!isActive" class="button" type="button" @click="answer('confirm')">{{ t('newsletterConfirm') }}</button>
        <button class="button button--quiet" type="button" @click="answer('unsubscribe')">{{ t('newsletterStop') }}</button>
      </p>
    </StatusMessage>
    <form v-else novalidate @submit.prevent="subscribe">
      <StatusMessage v-if="state === 'failed'" :key="attempt" tone="error" focus>{{ failure }}</StatusMessage>
      <FormField v-slot="{ attrs }" :label="t('email')" required :error="errors.email ? t('invalidEmail') : null"><input v-model="email" v-bind="attrs" type="email" autocomplete="email"></FormField>
      <fieldset>
        <legend>{{ t('topics') }}</legend>
        <label v-for="(label, topic) in TOPICS" :key="topic" class="check"><input v-model="topics" type="checkbox" :value="topic"><span>{{ t(label) }}</span></label>
        <p v-if="errors.topics" class="field-error">{{ t('chooseTopic') }}</p>
      </fieldset>
      <div>
        <label class="check"><input v-model="privacyAccepted" type="checkbox" required><RichText :html="content.consentText" /></label>
        <p v-if="errors.privacyAccepted" class="field-error">{{ t('consentRequired') }}</p>
      </div>
      <button class="button" type="submit" :disabled="state === 'sending'">{{ t('subscribe') }}</button>
    </form>
  </div>
</template>

<style scoped>
form { display: grid; gap: 1.3rem; max-width: 36rem; }
form .button { justify-self: start; }
fieldset { display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: 0.6rem 1.5rem; margin: 0; padding: 0; border: 0; }
legend { margin-bottom: 0.5rem; font-weight: 650; }
.row { display: flex; flex-wrap: wrap; gap: 0.75rem; }
</style>
