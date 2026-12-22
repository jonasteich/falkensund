<script setup lang="ts">
import type { PluginForm } from '#shared/cms'

interface Reading { readOn: string, value: number, source: string, needsReview: boolean }
interface Meter { id: number, number: string, commodity: string, address: string, readings: Reading[], form: PluginForm }
const props = defineProps<{ headerHidden?: boolean, content: { header: string, data: { customer: string, meters: Meter[] } } }>()
const { t } = useLanguage()
</script>

<template>
  <ElementHead :header="props.content.header" :hidden="headerHidden"><p class="lead">{{ t('greeting', { name: content.data.customer }) }}</p></ElementHead>
  <p v-if="content.data.meters.length === 0">{{ t('metersNone') }}</p>
  <MeterCard v-for="meter in content.data.meters" :key="meter.id" :meter="meter" />
</template>
