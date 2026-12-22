<script setup lang="ts">
const { language } = useLanguage()
const { data: site } = await useSite()

useHead({
  htmlAttrs: {
    'lang': () => (language.value === 'en' ? 'en' : 'de'),
    'data-language': language,
    'data-theme': () => site.value?.site.theme ?? 'stadtwerke',
  },
  link: [{ rel: 'icon', type: 'image/svg+xml', href: () => (site.value?.site.theme === 'baeder' ? '/icon-baeder.svg' : '/icon.svg') }],
  meta: [{ name: 'viewport', content: 'width=device-width, initial-scale=1' }],
})
</script>

<template>
  <NuxtPage />
</template>
