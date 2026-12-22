<script setup lang="ts">
const props = defineProps<{ headerHidden?: boolean, content: { header: string, bodytext: string[][], tableCaption: string, tableHeaderPosition: number, tableTfoot: string | number } }>()
const hasHead = computed(() => Number(props.content.tableHeaderPosition) === 1)
const hasRowHead = computed(() => Number(props.content.tableHeaderPosition) === 2)
const rows = computed(() => props.content.bodytext.slice(hasHead.value ? 1 : 0, Number(props.content.tableTfoot) ? -1 : undefined))
const foot = computed(() => (Number(props.content.tableTfoot) ? props.content.bodytext.at(-1) : undefined))
</script>

<template>
  <ElementHead :header="content.header" :hidden="headerHidden" />
  <div class="scroll-x" tabindex="0" role="region" :aria-label="content.tableCaption || content.header">
    <table>
      <caption v-if="content.tableCaption">{{ content.tableCaption }}</caption>
      <thead v-if="hasHead"><tr><component :is="cell ? 'th' : 'td'" v-for="(cell, index) in content.bodytext[0]" :key="index" :scope="cell ? 'col' : undefined">{{ cell }}</component></tr></thead>
      <tbody>
        <tr v-for="(row, line) in rows" :key="line">
          <component :is="index === 0 && hasRowHead ? 'th' : 'td'" v-for="(cell, index) in row" :key="index" :scope="index === 0 && hasRowHead ? 'row' : undefined">{{ cell }}</component>
        </tr>
      </tbody>
      <tfoot v-if="foot"><tr><td v-for="(cell, index) in foot" :key="index">{{ cell }}</td></tr></tfoot>
    </table>
  </div>
</template>

<style scoped>
.scroll-x { max-width: 52rem; }
</style>
