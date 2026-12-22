<script setup lang="ts">
import type { LanguageItem } from '#shared/cms'

/** Header and footer around every page. Lives inside the page, because only the page knows its translations. */
defineProps<{ languages?: LanguageItem[] }>()
const emit = defineEmits<{ navigate: [to: string] }>()
const { t } = useLanguage()
const { data: site } = useSite()
</script>

<template>
  <div>
    <a class="skip" href="#content">{{ t('skip') }}</a>
    <SiteHeader v-if="site" :site="site" :languages="languages" @navigate="emit('navigate', $event)" />
    <main id="content" tabindex="-1"><slot /></main>
    <SiteFooter v-if="site" :site="site" />
  </div>
</template>

<style>
.skip { position: absolute; z-index: 20; left: 1rem; top: -5rem; padding: 0.8rem 1.2rem; background: var(--signal); color: #06292b; font-weight: 700; }
.skip:focus { top: 1rem; }
main:focus { outline: none; }
</style>
