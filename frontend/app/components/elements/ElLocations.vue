<script setup lang="ts">
import type { ImageFile } from '#shared/cms'
import { isOpenAt, weekPlan, type OpeningHours } from '#shared/opening'

interface Location extends OpeningHours { id: number, name: string, street: string, zip: string, city: string, phone: string, image: ImageFile | null }
defineProps<{ headerHidden?: boolean, content: { header: string, intro: string | null, locations: Location[] } }>()
const { t, date } = useLanguage()
const now = useState('locations:now', () => new Date().toISOString())
onMounted(() => (now.value = new Date().toISOString()))
// 2024-01-01 was a Monday
const weekday = (day: number) => date(`2024-01-0${day}T12:00:00Z`, { weekday: 'long' })
const clock = (value: string) => value.replace(/^0/, '')
</script>

<template>
  <ElementHead :header="content.header" :intro="content.intro" :hidden="headerHidden" />
  <article v-for="location in content.locations" :key="location.id">
    <ResponsiveImage v-if="location.image" :image="location.image" sizes="(min-width: 62rem) 30rem, 100vw" />
    <div class="facts">
      <h3>{{ location.name }}</h3>
      <p>{{ location.street }}<br>{{ location.zip }} {{ location.city }}</p>
      <p v-if="location.phone"><a :href="`tel:${location.phone.replace(/[^\d+]/g, '')}`">{{ location.phone }}</a></p>
    </div>
    <div v-if="location.openingHours.length">
      <p :class="['now', { 'now--open': isOpenAt(location, new Date(now)) }]">{{ isOpenAt(location, new Date(now)) ? t('openNow') : t('closedNow') }}</p>
      <table>
        <caption class="visually-hidden">{{ location.name }}</caption>
        <tbody>
          <tr v-for="day in weekPlan(location.openingHours)" :key="day.weekday">
            <th scope="row">{{ weekday(day.weekday) }}</th>
            <td>{{ day.ranges.length ? day.ranges.map((range) => `${clock(range.opens)} – ${clock(range.closes)}`).join(', ') : t('closed') }}</td>
          </tr>
        </tbody>
      </table>
      <template v-if="location.exceptions.length">
        <h4>{{ t('exceptions') }}</h4>
        <ul class="plain-list"><li v-for="exception in location.exceptions" :key="exception.day">{{ date(exception.day, { weekday: 'short', day: 'numeric', month: 'long' }) }}: {{ exception.opens && exception.closes ? `${clock(exception.opens)} – ${clock(exception.closes)}` : t('closed') }}<template v-if="exception.note"> ({{ exception.note }})</template></li></ul>
      </template>
    </div>
  </article>
</template>

<style scoped>
article { display: grid; gap: 1.75rem clamp(2rem, 4vw, 4rem); }
article + article { margin-top: 3rem; padding-top: 3rem; border-top: 1px solid var(--line); }
article > img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 4px; }
.facts > * + * { margin-top: 0.75rem; }
.now { margin-bottom: 0.5rem; font-weight: 700; color: var(--alarm); }
.now--open { color: var(--ok); }
th, td { padding-block: 0.4rem; font-family: inherit; }
th { font-weight: 400; }
h4 { margin: 1.25rem 0 0.4rem; font-size: 1.1rem; }
@media (min-width: 62rem) { article:has(> img) { grid-template-columns: 1.1fr 1fr 1.2fr; } article:not(:has(> img)) { grid-template-columns: 1fr 1.2fr; } }
</style>
