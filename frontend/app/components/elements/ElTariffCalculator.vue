<script setup lang="ts">
import type { Link } from '#shared/cms'

interface Offer {
  id: number, name: string, description: string, features: string[], green: boolean, contractMonths: number
  basePriceCents: number, unitPriceCentiCents: number, yearlyCents: number, monthlyCents: number, validUntil: string | null
}
const props = defineProps<{ headerHidden?: boolean, content: { header: string, intro: string | null, ctaLink: Link | null, commodity: string, defaultConsumption: number } }>()
const { t, number } = useLanguage()
const api = useApi()

const zip = ref('')
const consumption = ref<number | string>(props.content.defaultConsumption || 2500)
const state = ref<'idle' | 'sending' | 'done' | 'invalid' | 'failed'>('idle')
const errors = ref<Record<string, string[]>>({})
const answer = shallowRef<{ available: boolean, consumption: number, offers: Offer[] } | null>(null)
const unit = computed(() => (props.content.commodity === 'water' ? 'm³' : 'kWh'))
const households = computed(() => (props.content.commodity === 'power' ? [1500, 2500, 3500, 4250] : []))
const euro = (cents: number) => number(cents / 100, { style: 'currency', currency: 'EUR' })
const unitPrice = (centiCents: number) => `${number(centiCents / 100, { minimumFractionDigits: 2 })} ct`

async function calculate() {
  state.value = 'sending'
  errors.value = {}
  const query = new URLSearchParams({ commodity: props.content.commodity, consumption: String(consumption.value).trim(), zip: zip.value.trim() })
  const { status, data, problem } = await api<{ available: boolean, consumption: number, offers: Offer[] }>(`tariffs/quote?${query}`)
  answer.value = data
  errors.value = problem?.errors ?? {}
  state.value = data ? 'done' : status === 422 ? 'invalid' : 'failed'
}
</script>

<template>
  <ElementHead :header="content.header" :intro="content.intro" :hidden="headerHidden" />
  <form class="calculator" novalidate @submit.prevent="calculate">
    <FormField v-slot="{ attrs }" :label="t('zip')" required :error="errors.zip ? t('invalid') : null"><input v-model="zip" v-bind="attrs" inputmode="numeric" autocomplete="postal-code" maxlength="5"></FormField>
    <FormField v-slot="{ attrs }" :label="`${t('consumption')} (${unit})`" required :error="errors.consumption ? t('range') : null"><input v-model="consumption" v-bind="attrs" inputmode="numeric"></FormField>
    <button class="button button--signal" type="submit" :disabled="state === 'sending'">{{ t('calculate') }}</button>
    <div v-if="households.length" class="presets">
      <button v-for="(amount, index) in households" :key="amount" type="button" :aria-pressed="Number(consumption) === amount" @click="consumption = amount">{{ index === 0 ? t('person1') : t('persons', { n: index + 1 }) }}</button>
    </div>
  </form>
  <div aria-live="polite">
    <StatusMessage v-if="state === 'failed'" tone="error" class="answer">{{ t('formFailed') }}</StatusMessage>
    <p v-else-if="answer && !answer.available" class="answer lead">{{ t('tariffArea') }}</p>
    <p v-else-if="answer && answer.offers.length === 0" class="answer lead">{{ t('tariffNone') }}</p>
    <div v-else-if="answer" class="answer">
      <h3 class="visually-hidden">{{ t('tariffResult') }}</h3>
      <ul class="plain-list offers">
        <li v-for="(offer, index) in answer.offers" :key="offer.id">
          <h4>{{ offer.name }}<small v-if="index === 0 && answer.offers.length > 1"> {{ t('tariffCheapest') }}</small></h4>
          <p class="price"><strong>{{ euro(offer.monthlyCents) }}</strong> {{ t('perMonth') }}</p>
          <p>{{ euro(offer.yearlyCents) }} {{ t('perYear') }}</p>
          <p v-if="offer.description">{{ offer.description }}</p>
          <ul><li v-for="feature in offer.features" :key="feature">{{ feature }}</li></ul>
          <dl>
            <div><dt>{{ t('basePrice') }}</dt><dd>{{ euro(offer.basePriceCents) }}</dd></div>
            <div><dt>{{ t(unit === 'm³' ? 'unitPriceWater' : 'unitPrice') }}</dt><dd>{{ unitPrice(offer.unitPriceCentiCents) }}</dd></div>
          </dl>
          <p>{{ offer.contractMonths ? t('contract', { n: offer.contractMonths }) : t('contractNone') }}</p>
          <SmartLink v-if="content.ctaLink" :to="content.ctaLink" class="button">{{ t('tariffChoose') }}</SmartLink>
        </li>
      </ul>
    </div>
  </div>
</template>

<style scoped>
.calculator { display: grid; gap: 1.2rem; align-items: start; padding: clamp(1.4rem, 3.5vw, 2.5rem); border-radius: 6px; background: var(--petrol); color: #fff; }
.calculator :deep(.field-error) { width: fit-content; padding: 0.1rem 0.5rem; background: #fff; color: var(--alarm); }
.calculator :focus-visible { outline-color: #fff; box-shadow: none; }
.button--signal { min-height: 3rem; align-self: end; }
.presets { display: flex; flex-wrap: wrap; gap: 0.5rem; }
.presets button { min-height: 2.5rem; padding: 0.3rem 1rem; border: 2px solid #fff; border-radius: 999px; background: none; color: #fff; }
.presets button:hover, .presets [aria-pressed='true'] { background: #fff; color: #06292b; }
.answer { margin-top: 2rem; }
.offers { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 18rem), 1fr)); gap: 2.5rem; }
.offers > li { display: flex; flex-direction: column; gap: 0.75rem; padding-top: 1.25rem; border-top: var(--pipe) solid var(--petrol); }
.offers > li:first-child { border-color: var(--signal); }
h4 { font-size: var(--step-2); }
small { font: 700 var(--step--1)/1 var(--text); }
.price strong { font: 600 3rem/1 var(--display); }
.offers ul { padding-left: 1.2rem; margin: 0; }
dl { margin: 0; }
dl > div { display: flex; justify-content: space-between; gap: 1rem; padding-block: 0.4rem; border-bottom: 1px solid var(--line); }
dd { margin: 0; font-weight: 650; font-variant-numeric: tabular-nums; }
.offers .button { margin-top: auto; }
@media (min-width: 50rem) { .calculator { grid-template-columns: 1fr 1fr auto; } .presets { grid-column: 1 / -1; } }
</style>
