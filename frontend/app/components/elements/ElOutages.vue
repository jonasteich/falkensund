<script setup lang="ts">
import type { Outage } from '#shared/cms'

const props = defineProps<{ headerHidden?: boolean, content: { header: string, commodity: string, showPlanned: boolean } }>()
const { t, tCode, dateTime, time, language } = useLanguage()
const { data: site } = useSite()
const { outages, failed } = useOutages(() => props.content.commodity)

const groups = computed<{ key: string, title: string, items: Outage[] }[]>(() => [
  { key: 'current', title: t('outagesCurrent'), items: outages.value?.current ?? [] },
  { key: 'planned', title: t('outagesPlanned'), items: props.content.showPlanned ? outages.value?.planned ?? [] : [] },
  { key: 'resolved', title: t('outagesResolved'), items: outages.value?.resolved ?? [] },
].filter((group) => group.items.length > 0))
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden">
    <p v-if="outages && !failed" class="muted">{{ t('outagesUpdated', { time: time(outages.generatedAt) }) }}</p>
  </ElementHead>
  <StatusMessage v-if="failed" tone="error">{{ t('outagesFailed', { phone: site?.site.emergencyPhone ?? '' }) }}</StatusMessage>
  <div v-else-if="outages" aria-live="polite">
    <p v-if="outages.current.length === 0" class="fine">{{ t('outagesNone') }}</p>
    <div v-for="group in groups" :key="group.key" :class="['group', `group--${group.key}`]">
      <h3>{{ group.title }}</h3>
      <article v-for="outage in group.items" :key="outage.id">
        <CommodityIcon :name="outage.commodity" />
        <div>
          <p class="kind">{{ tCode(outage.commodity) }} · {{ tCode(outage.kind === 'planned' && outage.state === 'reported' ? 'planned' : outage.state) }}</p>
          <h4 :lang="outage.translated ? undefined : 'de'">{{ outage.title }}</h4>
          <p v-if="!outage.translated && language !== 'de'" class="muted">{{ t('outagesUntranslated') }}</p>
          <p class="when"><template v-if="outage.resolvedAt">{{ t('outageFixed', { date: dateTime(outage.resolvedAt) }) }}</template><template v-else>{{ t(outage.kind === 'planned' ? 'outageFrom' : 'outageSince', { date: dateTime(outage.startsAt) }) }}</template><template v-if="outage.expectedEnd && !outage.resolvedAt">, {{ t('outageUntil', { date: dateTime(outage.expectedEnd) }) }}</template></p>
          <p v-if="outage.description" :lang="outage.translated ? undefined : 'de'">{{ outage.description }}</p>
          <p v-if="outage.districts.length || outage.streets"><strong>{{ t('outageStreets') }}:</strong> {{ [outage.districts.join(', '), outage.streets].filter(Boolean).join('. ') }}</p>
          <ol v-if="outage.updates.length && group.key === 'current'" class="plain-list updates">
            <li v-for="update in outage.updates" :key="update.at + update.message"><time :datetime="update.at">{{ time(update.at) }}</time><span :lang="outage.translated ? undefined : 'de'">{{ update.message }}</span></li>
          </ol>
        </div>
      </article>
    </div>
  </div>
</template>

<style scoped>
.fine { font: 600 var(--step-2)/1.2 var(--display); color: var(--ok); }
.group { margin-top: 2.5rem; }
.group h3 { padding-bottom: 0.6rem; border-bottom: 2px solid var(--ink); }
article { display: grid; grid-template-columns: auto 1fr; gap: 1.25rem; padding-block: 1.5rem; border-bottom: 1px solid var(--line); }
article > div { max-width: 48rem; }
article > div > * + * { margin-top: 0.5rem; }
h4 { font-size: var(--step-1); }
.kind { font-weight: 700; }
.group--current .kind { color: var(--alarm); }
.when { font-variant-numeric: tabular-nums; }
.updates { position: relative; margin-top: 1rem !important; }
.updates li { position: relative; display: grid; grid-template-columns: max-content 1fr; column-gap: 0.75rem; padding: 0.35rem 0 0.35rem 1.75rem; }
.updates li::before { content: ''; position: absolute; left: 0; top: 0.75rem; width: 0.8rem; height: 0.8rem; border: 3px solid var(--alarm); border-radius: 50%; background: #fff; z-index: 1; }
.updates li:not(:last-child)::after { content: ''; position: absolute; left: 0.3rem; top: 1rem; bottom: -0.8rem; width: 3px; background: var(--alarm); }
.updates time { font-weight: 700; font-variant-numeric: tabular-nums; }
</style>
