<script setup lang="ts">
import type { EventDetail } from '#shared/cms'

const props = defineProps<{ event: EventDetail, listUrl: string }>()
const { t, tCode, date, dateTime, time } = useLanguage()
const submit = usePluginSubmit()

const values = reactive({ firstName: '', lastName: '', email: '', seats: 1, note: '', privacyAccepted: false })
const errors = ref<Record<string, string[]>>({})
const state = ref<'idle' | 'sending' | 'sent' | 'failed'>('idle')
const failure = ref('')
const registration = computed(() => props.event.registration)
const isWaitlist = computed(() => registration.value?.state === 'waitlist')
const maxSeats = computed(() => Math.max(1, registration.value?.maxSeats ?? 1))
const sameDay = computed(() => date(props.event.startsAt) === date(props.event.endsAt))
const errorOf = (field: string) => errors.value[field]?.[0] ?? null

useHead({
  script: [{
    type: 'application/ld+json',
    innerHTML: JSON.stringify({
      '@context': 'https://schema.org',
      '@type': 'Event',
      'name': props.event.title,
      'description': props.event.teaser,
      'startDate': props.event.startsAt,
      'endDate': props.event.endsAt,
      'eventStatus': `https://schema.org/${props.event.cancelled ? 'EventCancelled' : 'EventScheduled'}`,
      'location': props.event.location && { '@type': 'Place', 'name': props.event.location.name, 'address': props.event.location.address },
    }).replaceAll('<', String.raw`\u003c`),
  }],
})

async function register() {
  const form = props.event.form
  if (!form || state.value === 'sending') return
  state.value = 'sending'
  errors.value = {}
  const field = (name: string) => `${form.fieldPrefix}[${name}]`
  const { status, result } = await submit<{ status?: string, data?: { status: string, errors?: Record<string, string[]> } }>('fsevents_calendar', form.action, {
    ...form.hidden,
    [field('firstName')]: values.firstName, [field('lastName')]: values.lastName, [field('email')]: values.email,
    [field('seats')]: String(values.seats), [field('note')]: values.note, [field('privacyAccepted')]: values.privacyAccepted ? '1' : '',
  })
  if (status === 202) {
    state.value = 'sent'
    return
  }
  state.value = 'failed'
  errors.value = result?.data?.errors ?? {}
  failure.value = status === 429 ? t('tooMany') : status === 409 ? tCode(`reason.${result?.data?.status}`, 'formFailed') : status === 422 ? t('formErrors') : t('formFailed')
}
</script>

<template>
  <article class="event">
    <header>
      <p v-if="event.categories.length" class="topic">{{ event.categories.map((category) => category.title).join(', ') }}</p>
      <h1>{{ event.title }}</h1>
      <p class="lead">{{ event.teaser }}</p>
    </header>
    <StatusMessage v-if="event.cancelled" tone="error"><strong>{{ t('eventCancelled') }}</strong></StatusMessage>
    <div class="grid">
      <div class="main">
        <ResponsiveImage v-if="event.image" :image="event.image" eager sizes="(min-width: 62rem) 46rem, 100vw" />
        <RichText :html="event.description" class="copy" />
      </div>
      <div class="facts"><dl>
        <div><dt>{{ t('eventWhen') }}</dt><dd><time :datetime="event.startsAt">{{ date(event.startsAt, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) }}, {{ time(event.startsAt) }}</time> – {{ sameDay ? time(event.endsAt) : dateTime(event.endsAt) }}</dd></div>
        <div v-if="event.location"><dt>{{ t('eventWhere') }}</dt><dd>{{ event.location.name }}<br>{{ event.location.address }}</dd></div>
        <div v-if="event.price"><dt>{{ t('eventPrice') }}</dt><dd><span class="nowrap">{{ event.price }}</span></dd></div>
        <div v-if="registration && !event.cancelled">
          <dt>{{ t('seats') }}</dt>
          <dd>{{ registration.state === 'open' ? t('eventSeatsFree', { n: registration.free, m: registration.capacity }) : t(registration.state === 'waitlist' ? 'eventWaitlistOpen' : registration.state === 'full' ? 'eventFull' : 'eventClosed') }}</dd>
          <dd v-if="registration.state === 'open'" class="muted">{{ t('eventClosesAt', { date: dateTime(registration.closesAt) }) }}</dd>
        </div>
        </dl>
        <div class="tools">
          <a v-if="event.form" href="#registration" class="button">{{ t(isWaitlist ? 'eventWaitlist' : 'eventRegister') }}</a>
          <a v-if="!event.cancelled" :href="`/_cms?path=${encodeURIComponent(event.calendarUrl)}`" download>{{ t('eventCalendar') }}</a>
          <SmartLink :to="listUrl">{{ t('eventAll') }}</SmartLink>
        </div>
      </div>
    </div>

    <section v-if="event.form" id="registration" class="registration">
      <h2>{{ t(isWaitlist ? 'eventWaitlist' : 'eventRegister') }}</h2>
      <StatusMessage v-if="state === 'sent'" tone="ok" focus><h3>{{ t('checkMail') }}</h3><p>{{ t('registrationCheckMail') }}</p></StatusMessage>
      <form v-else novalidate @submit.prevent="register">
        <StatusMessage v-if="state === 'failed'" :key="failure" tone="error" focus>{{ failure }}</StatusMessage>
        <p class="muted">{{ t('requiredHint') }}</p>
        <div class="pair">
          <FormField v-slot="{ attrs }" :label="t('firstName')" required :error="errorOf('firstName')"><input v-model="values.firstName" v-bind="attrs" autocomplete="given-name"></FormField>
          <FormField v-slot="{ attrs }" :label="t('lastName')" required :error="errorOf('lastName')"><input v-model="values.lastName" v-bind="attrs" autocomplete="family-name"></FormField>
        </div>
        <div class="pair">
          <FormField v-slot="{ attrs }" :label="t('email')" required :error="errorOf('email')"><input v-model="values.email" v-bind="attrs" type="email" autocomplete="email"></FormField>
          <FormField v-slot="{ attrs }" :label="t('seats')" required :error="errorOf('seats')"><select v-model.number="values.seats" v-bind="attrs"><option v-for="count in maxSeats" :key="count">{{ count }}</option></select></FormField>
        </div>
        <FormField v-slot="{ attrs }" :label="t('note')" :error="errorOf('note')"><textarea v-model="values.note" v-bind="attrs" maxlength="1000" /></FormField>
        <div>
          <label class="check"><input v-model="values.privacyAccepted" type="checkbox" required :aria-invalid="errorOf('privacyAccepted') ? true : undefined"><span>{{ t('privacyAccepted') }} *</span></label>
          <p v-if="errorOf('privacyAccepted')" class="field-error">{{ t('consentRequired') }}</p>
        </div>
        <button class="button" type="submit" :disabled="state === 'sending'">{{ t(isWaitlist ? 'eventWaitlist' : 'eventRegister') }}</button>
      </form>
    </section>
  </article>
</template>

<style scoped>
.event > * + * { margin-top: 2.25rem; }
header { max-width: 54rem; }
header > * + * { margin-top: 0.9rem; }
h1 { font-size: clamp(2.2rem, 1.6rem + 2.4vw, 3.6rem); }
.topic { font-weight: 700; color: var(--petrol); }
.grid { display: grid; gap: 2.5rem; }
.main img { width: 100%; border-radius: 4px; }
.copy { max-width: var(--measure); margin-top: 2rem; }
.facts { align-self: start; }
dl { margin: 0; }
dl > div, .tools { padding-block: 1rem; border-top: 1px solid var(--line); }
dt { font-weight: 700; }
dd { margin: 0.15rem 0 0; }
.tools { display: grid; gap: 0.75rem; justify-items: start; }
.registration { padding: clamp(1.5rem, 4vw, 3rem); border-radius: 6px; background: var(--mint-light); }
.registration h2 { margin-bottom: 1.5rem; }
form { display: grid; gap: 1.4rem; max-width: 46rem; }
form .button { justify-self: start; }
.pair { display: grid; gap: 1.4rem; }
@media (min-width: 40rem) { .pair { grid-template-columns: 1fr 1fr; } }
@media (min-width: 62rem) { .grid { grid-template-columns: 2fr 1fr; gap: 4rem; } }
</style>
