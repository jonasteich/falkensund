<script setup lang="ts">
import type { LoginField } from '#shared/forms'
import { hiddenLoginValues, loginFieldName } from '#shared/forms'
import { safePath } from '#shared/redirect'

interface LoginData {
  form: { action: string, elements: LoginField[] } | null
  message?: { header?: string, message?: string }
  status?: string, recovery?: string | { href?: string }, errors?: unknown
  backToLogin?: { url: string, text: string }, flashMessages?: unknown[]
}
const props = defineProps<{ headerHidden?: boolean, content: { header: string, data: LoginData } }>()
const { t } = useLanguage()
const route = useRoute()
const submit = usePluginSubmit()
const { data: site, refresh } = await useSite()

const data = shallowRef(props.content.data)
// After logging out the page is loaded again, this time with the login form.
watch(() => props.content.data, (next) => (data.value = next))
const values = reactive<Record<string, string>>({})
const state = ref<'idle' | 'sending' | 'failed' | 'sent'>('idle')
const failure = ref('')
const attempt = ref(0)

const fields = computed(() => data.value.form?.elements ?? [])
const inputs = computed(() => fields.value.filter((field) => ['text', 'email', 'password'].includes(field.type)))
const kind = computed<'login' | 'recovery' | 'change'>(() => {
  const names = inputs.value.map((field) => field.name)
  if (names.includes('newPass')) return 'change'
  return names.includes('pass') ? 'login' : 'recovery'
})
const recoveryLink = computed(() => (typeof data.value.recovery === 'string' ? data.value.recovery : data.value.recovery?.href))
const isLoggedIn = computed(() => site.value?.user?.logged === true)
const labelOf = (field: LoginField) => t(({ user: 'userIdentifier', userIdentifier: 'userIdentifier', pass: 'password', newPass: 'newPassword', newPassRepeat: 'newPasswordRepeat' } as const)[field.name ?? ''] ?? 'userIdentifier')
const autocompleteOf = (field: LoginField) => (field.type !== 'password' ? 'username' : kind.value === 'change' ? 'new-password' : 'current-password')

async function send() {
  const form = data.value.form
  if (!form || state.value === 'sending') return
  state.value = 'sending'
  const mode = kind.value
  const body = { ...hiddenLoginValues(fields.value), ...Object.fromEntries(inputs.value.map((field) => [loginFieldName(field), values[field.name!] ?? ''])) }
  const { status, result, redirect } = await submit<{ data: LoginData }>('felogin_login', form.action, body)
  attempt.value++
  if (mode === 'login') {
    await refresh()
    if (isLoggedIn.value) {
      await navigateTo(safePath(route.query.return, redirect ?? site.value?.site.account ?? '/'))
      return
    }
    failure.value = status === 429 ? t('tooMany') : t('loginFailed')
    state.value = 'failed'
    // Tokens are good for one attempt
    if (result?.data?.form) data.value = result.data
    return
  }
  if (mode === 'recovery' && status < 400) {
    state.value = 'sent'
    return
  }
  if (mode === 'change' && redirect) {
    await navigateTo(redirect)
    return
  }
  if (result?.data?.form) data.value = result.data
  failure.value = t('formFailed')
  state.value = 'failed'
}

async function logout() {
  await submit('felogin_login', route.path, { logintype: 'logout' })
  await refresh()
  await refreshNuxtData()
}
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden" />
  <div v-if="isLoggedIn" class="login">
    <p class="lead">{{ t('loginDone') }}</p>
    <p class="row"><SmartLink v-if="site?.site.account" :to="site.site.account" class="button">{{ t('account') }}</SmartLink><button class="button button--quiet" type="button" @click="logout">{{ t('logout') }}</button></p>
  </div>
  <StatusMessage v-else-if="state === 'sent'" tone="ok" focus>{{ t('recoverySent') }}</StatusMessage>
  <form v-else-if="data.form" class="login" @submit.prevent="send">
    <StatusMessage v-if="state === 'failed'" :key="attempt" tone="error" focus>{{ failure }}</StatusMessage>
    <h3 v-if="kind !== 'login'">{{ kind === 'recovery' ? t('forgot') : t('newPassword') }}</h3>
    <FormField v-for="field in inputs" :key="field.name" v-slot="{ attrs }" :label="labelOf(field)" required>
      <input v-model="values[field.name!]" v-bind="attrs" :type="field.type === 'password' ? 'password' : 'text'" :autocomplete="autocompleteOf(field)" autocapitalize="none" spellcheck="false">
    </FormField>
    <button class="button" type="submit" :disabled="state === 'sending'">{{ t(kind === 'login' ? 'login' : kind === 'recovery' ? 'sendLink' : 'savePassword') }}</button>
    <p v-if="kind === 'login' && recoveryLink"><SmartLink :to="recoveryLink">{{ t('forgot') }}</SmartLink></p>
    <p v-else-if="data.backToLogin"><SmartLink :to="route.path">{{ t('backToLogin') }}</SmartLink></p>
  </form>
</template>

<style scoped>
.login { display: grid; gap: 1.4rem; max-width: 28rem; }
.login > .button { justify-self: start; }
.row { display: flex; flex-wrap: wrap; gap: 0.75rem; }
</style>
