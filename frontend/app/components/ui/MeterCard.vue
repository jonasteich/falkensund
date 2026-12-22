<script setup lang="ts">
import type { PluginForm } from '#shared/cms'

interface Reading { readOn: string, value: number, source: string, needsReview: boolean }
const props = defineProps<{ meter: { id: number, number: string, commodity: string, address: string, readings: Reading[], form: PluginForm } }>()
const { t, tCode, date, number } = useLanguage()
const submit = usePluginSubmit()

const readings = shallowRef(props.meter.readings)
const today = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Berlin' }).format(new Date())
const values = reactive({ amount: '', readOn: today })
const errors = ref<Record<string, string[]>>({})
const state = ref<'idle' | 'sending' | 'saved' | 'review' | 'failed'>('idle')
const failure = ref('')
const attempt = ref(0)
const unit = computed(() => (props.meter.commodity === 'water' || props.meter.commodity === 'gas' ? 'm³' : 'kWh'))
const errorOf = (field: string) => (errors.value[field]?.[0] ? tCode(`reading.${errors.value[field][0]}`) : null)

async function save() {
  if (state.value === 'sending') return
  state.value = 'sending'
  errors.value = {}
  const { form } = props.meter
  const { status, result } = await submit<{ status: string, readings?: Reading[], needsReview?: boolean, errors?: Record<string, string[]>, data?: { errors?: Record<string, string[]> } }>('fsservice_portal', form.action, {
    ...form.hidden, [`${form.fieldPrefix}[amount]`]: String(values.amount).replace(/[.\s]/g, ''), [`${form.fieldPrefix}[readOn]`]: values.readOn,
  })
  attempt.value++
  if (status === 201 && result?.readings) {
    readings.value = result.readings
    state.value = result.needsReview ? 'review' : 'saved'
    values.amount = ''
    return
  }
  errors.value = result?.data?.errors ?? result?.errors ?? {}
  failure.value = status === 429 ? t('tooMany') : Object.keys(errors.value).length ? t('formErrors') : t('formFailed')
  state.value = 'failed'
}
</script>

<template>
  <section class="meter">
    <header><CommodityIcon :name="meter.commodity" /><div><h3>{{ tCode(meter.commodity) }}</h3><p>{{ t('meterNumber', { n: meter.number }) }}, {{ meter.address }}</p></div></header>
    <form novalidate @submit.prevent="save">
      <h4>{{ t('readingNew') }}</h4>
      <StatusMessage v-if="state === 'failed'" :key="attempt" tone="error" focus>{{ failure }}</StatusMessage>
      <StatusMessage v-else-if="state === 'saved' || state === 'review'" :key="attempt" tone="ok" focus>{{ t('readingSaved') }}<template v-if="state === 'review'"> {{ t('readingReview') }}</template></StatusMessage>
      <FormField v-slot="{ attrs }" :label="`${t('readingValue')} (${unit})`" required :error="errorOf('amount')"><input v-model="values.amount" v-bind="attrs" inputmode="numeric" autocomplete="off" class="counter"></FormField>
      <FormField v-slot="{ attrs }" :label="t('readingDate')" required :error="errorOf('readOn')"><input v-model="values.readOn" v-bind="attrs" type="date" :max="today"></FormField>
      <button class="button" type="submit" :disabled="state === 'sending'">{{ t('readingSave') }}</button>
    </form>
    <table>
      <caption>{{ t('readingHistory') }}</caption>
      <thead><tr><th scope="col">{{ t('readingDate') }}</th><th scope="col" class="amount">{{ unit }}</th></tr></thead>
      <tbody><tr v-for="reading in readings" :key="reading.readOn"><td>{{ date(reading.readOn) }}</td><td class="amount">{{ number(reading.value) }}</td></tr></tbody>
    </table>
  </section>
</template>

<style scoped>
.meter { display: grid; gap: 2rem 4rem; padding-block: 2.5rem; border-top: 2px solid var(--ink); }
header { display: flex; gap: 1rem; align-items: center; }
form { display: grid; gap: 1.2rem; align-content: start; }
form .button { justify-self: start; }
h4 { font-size: var(--step-1); }
.counter { font: 600 1.6rem/1 var(--display) !important; letter-spacing: 0.15em; font-variant-numeric: tabular-nums; }
.amount { text-align: right; padding-right: 0; }
table { align-self: start; }
@media (min-width: 55rem) { .meter { grid-template-columns: 1fr 1fr; } header { grid-column: 1 / -1; } }
</style>
