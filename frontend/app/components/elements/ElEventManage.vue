<script setup lang="ts">
interface Registration { status: 'pending' | 'confirmed' | 'waitlisted' | 'cancelled' | 'expired', seats: number, event: { title: string, startsAt: string, url?: string } }
defineProps<{ headerHidden?: boolean, content: { header: string, bodytext?: string } }>()
const { t, tCode, dateTime } = useLanguage()
const api = useApi()
const route = useRoute()
const token = ref('')
const registration = shallowRef<Registration | null>(null)
const state = ref<'loading' | 'missing' | 'ready' | 'sending'>('loading')
const failure = ref('')
const changed = ref(0)

async function readToken() {
  token.value = /^#([\w.-]+)$/.exec(route.hash)?.[1] ?? ''
  registration.value = token.value ? (await api<Registration>(`event-registrations/${token.value}`)).data : null
  state.value = registration.value ? 'ready' : 'missing'
}
onMounted(readToken)
// The link may be opened while this page is already open: then only the fragment changes.
watch(() => route.hash, readToken)
async function act(action: 'confirm' | 'cancel') {
  state.value = 'sending'
  const { data, problem, status } = await api<Registration>(`event-registrations/${token.value}/${action}`, {})
  failure.value = problem ? (status === 429 ? t('tooMany') : tCode(`reason.${problem.code}`, 'formFailed')) : ''
  if (data) registration.value = data
  changed.value++
  state.value = 'ready'
}
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden"><RichText :html="content.bodytext" /></ElementHead>
  <p v-if="state === 'missing'" class="lead">{{ token ? t('linkInvalid') : t('manageMissing') }}</p>
  <div v-else-if="registration" class="manage">
    <h2>{{ registration.event.title }}</h2>
    <p>{{ dateTime(registration.event.startsAt) }}, {{ t('seats') }}: {{ registration.seats }}</p>
    <StatusMessage :key="changed" :tone="failure ? 'error' : registration.status === 'confirmed' ? 'ok' : 'info'" :focus="changed > 0"><strong>{{ failure || t(`status.${registration.status}`) }}</strong></StatusMessage>
    <p class="row">
      <button v-if="registration.status === 'pending'" class="button" type="button" :disabled="state === 'sending'" @click="act('confirm')">{{ t('manageConfirm') }}</button>
      <button v-if="!['cancelled', 'expired'].includes(registration.status)" class="button button--quiet" type="button" :disabled="state === 'sending'" @click="act('cancel')">{{ t('manageCancel') }}</button>
    </p>
  </div>
</template>

<style scoped>
.manage { display: grid; gap: 1.25rem; max-width: 40rem; }
.row { display: flex; flex-wrap: wrap; gap: 0.75rem; }
</style>
