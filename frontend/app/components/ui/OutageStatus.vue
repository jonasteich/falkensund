<script setup lang="ts">
import type { OutageList } from '#shared/cms'

/** One line for the stage: the most common question of a utility website, answered without a click. */
const { t } = useLanguage()
const { data: site } = useSite()
const { outages, failed } = useOutages()
const link = computed(() => site.value?.navigation.meta.find((item) => /(stoerungen|outages)$/.test(item.link))?.link)
const label = (list: OutageList) => {
  const count = list.current.length
  if (count === 0) return t('outagesNone')
  return count === 1 ? `${t('outagesOne')}: ${list.current[0]!.title}` : t('outagesMany', { n: count })
}
</script>

<template>
  <p v-if="outages && !failed" :class="['status', { 'status--alarm': outages.current.length }]">
    <SmartLink :to="link">{{ label(outages) }}</SmartLink>
  </p>
</template>

<style scoped>
.status { display: grid; grid-template-columns: auto 1fr; gap: 0.75rem; align-items: baseline; font-weight: 650; }
.status::before { content: ''; width: 0.95rem; height: 0.95rem; border-radius: 50%; background: var(--ok); translate: 0 0.12rem; }
.status--alarm::before { background: var(--alarm); box-shadow: 0 0 0 5px rgb(179 38 30 / 22%); }
a { color: inherit; }
</style>
