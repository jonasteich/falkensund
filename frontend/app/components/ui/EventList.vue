<script setup lang="ts">
import type { EventTeaser } from '#shared/cms'

withDefaults(defineProps<{ events: EventTeaser[], tag?: 'h2' | 'h3' }>(), { tag: 'h3' })
const { t, date, time } = useLanguage()
const seats = (event: EventTeaser) => {
  if (event.cancelled) return t('eventCancelled')
  if (!event.registration) return t('eventOpenEntry')
  const { state, free, capacity } = event.registration
  if (state === 'open') return t('eventSeatsFree', { n: free, m: capacity })
  return t(state === 'waitlist' ? 'eventWaitlistOpen' : state === 'full' ? 'eventFull' : 'eventClosed')
}
</script>

<template>
  <div class="events"><ol class="plain-list">
    <li v-for="event in events" :key="event.id" :class="{ cancelled: event.cancelled }">
      <time :datetime="event.startsAt"><span class="day">{{ date(event.startsAt, { day: 'numeric' }).replace('.', '') }}</span><span>{{ date(event.startsAt, { weekday: 'short' }) }}, {{ date(event.startsAt, { month: 'short' }) }}</span></time>
      <div>
        <component :is="tag" class="item-title"><SmartLink :to="event.url">{{ event.title }}</SmartLink></component>
        <p v-if="event.teaser">{{ event.teaser }}</p>
        <p class="muted">{{ time(event.startsAt) }}<template v-if="event.location">, {{ event.location.name }}</template><template v-if="event.price">, <span class="nowrap">{{ event.price }}</span></template></p>
        <p class="seats">{{ seats(event) }}</p>
      </div>
      <ResponsiveImage v-if="event.image" :image="event.image" sizes="14rem" />
    </li>
  </ol></div>
</template>

<style scoped>
.events { container-type: inline-size; }
ol { border-bottom: 1px solid var(--line); }
li { position: relative; display: grid; grid-template-columns: 5rem 1fr; gap: 0.5rem 1.5rem; padding-block: 1.6rem; border-top: 1px solid var(--line); }
time { display: grid; align-content: start; font-weight: 650; }
.day { font: 600 3rem/0.95 var(--display); color: var(--petrol); }
li > div > * + * { margin-top: 0.4rem; }
.item-title a { color: inherit; }
.item-title a::after { content: ''; position: absolute; inset: 0; }
.seats { font-weight: 650; }
.cancelled .item-title { text-decoration: line-through; }
.cancelled .seats { color: var(--alarm); }
img { display: none; }
@container (min-width: 44rem) { li { grid-template-columns: 7rem 1fr 14rem; } img { display: block; width: 14rem; aspect-ratio: 3 / 2; object-fit: cover; border-radius: 4px; } }
</style>
