<script setup lang="ts">
defineProps<{ page: number, pages: number, previous: string | null, next: string | null }>()
const { t } = useLanguage()
</script>

<template>
  <nav v-if="pages > 1" class="pages" :aria-label="t('pageOf', { a: page, b: pages })">
    <SmartLink v-if="previous" :to="previous" class="button button--quiet" rel="prev">{{ t('previous') }}</SmartLink>
    <span>{{ t('pageOf', { a: page, b: pages }) }}</span>
    <SmartLink v-if="next" :to="next" class="button button--quiet" rel="next">{{ t('next') }}</SmartLink>
  </nav>
</template>

<style scoped>
.pages { display: flex; flex-wrap: wrap; align-items: center; gap: 1.25rem; margin-top: 2.5rem; }
</style>
