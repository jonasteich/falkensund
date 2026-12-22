// One Nuxt application serves both websites. The host decides which TYPO3 site answers (server/utils/cms.ts).
export default defineNuxtConfig({
  compatibilityDate: '2026-12-01',
  modules: ['@nuxt/eslint'],
  devtools: { enabled: false },
  css: [
    '@fontsource/barlow-semi-condensed/500.css',
    '@fontsource/barlow-semi-condensed/600.css',
    '@fontsource-variable/atkinson-hyperlegible-next/wght.css',
    '~/assets/main.css',
  ],
  components: [{ path: '~/components', pathPrefix: false }],
  runtimeConfig: {
    // NUXT_CMS_ORIGINS: "<public host>=<origin of the TYPO3 site>", several separated by spaces
    cmsOrigins: '',
    // NUXT_OUTAGE_WEBHOOK_ID / _SECRET: identifier and secret of the webhook record in TYPO3
    outageWebhookId: '',
    outageWebhookSecret: '',
  },
  typescript: { strict: true, tsConfig: { compilerOptions: { noUncheckedIndexedAccess: true } } },
  vite: { build: { assetsInlineLimit: 0 } },
})
