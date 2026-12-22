<script setup lang="ts">
import type { SiteData } from '#shared/cms'

defineProps<{ site: SiteData }>()
const { t } = useLanguage()
const tel = (phone: string) => `tel:${phone.replace(/[^\d+]/g, '')}`
</script>

<template>
  <footer class="site-footer">
    <!-- All pipes of the town end here -->
    <svg class="pipes" viewBox="0 0 1440 64" preserveAspectRatio="none" aria-hidden="true">
      <path d="M0 12H1440" stroke="var(--power)" /><path d="M0 28H1440" stroke="var(--water)" /><path d="M0 44H1440" stroke="var(--heat)" /><path d="M0 60H1440" stroke="var(--fiber)" />
    </svg>
    <div class="wrap grid">
      <div class="contact">
        <p class="address">{{ site.site.address }}</p>
        <p v-if="site.site.phone"><a :href="tel(site.site.phone)">{{ site.site.phone }}</a></p>
        <p v-if="site.site.email"><a :href="`mailto:${site.site.email}`">{{ site.site.email }}</a></p>
      </div>
      <nav class="columns" :aria-label="t('footerNavigation')">
        <div v-for="group in site.navigation.footer" :key="group.title">
          <h2>{{ group.title }}</h2>
          <ul class="plain-list"><li v-for="item in group.children" :key="item.link"><SmartLink :to="item.link">{{ item.title }}</SmartLink></li></ul>
        </div>
      </nav>
      <p v-if="site.site.emergencyPhone" class="emergency">
        <span>{{ t('emergency') }}</span>
        <a :href="tel(site.site.emergencyPhone)">{{ site.site.emergencyPhone }}</a>
      </p>
    </div>
  </footer>
</template>

<style scoped>
.site-footer { background: var(--ink); color: #fff; }
.pipes { display: block; width: 100%; height: 3.5rem; background: var(--petrol); }
.pipes path { stroke-width: 8; }
.grid { display: grid; gap: 2.5rem; padding-block: 3.5rem; }
a { display: inline-block; padding-block: 0.3rem; color: #fff; }
.address { white-space: pre-line; margin-bottom: 0.75rem; }
h2 { margin-bottom: 0.6rem; font-size: 1.2rem; letter-spacing: 0; }
.columns { display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 2rem; }
.emergency { display: grid; align-content: start; }
.emergency a { font: 600 var(--step-2)/1.2 var(--display); color: var(--signal); text-decoration: none; white-space: nowrap; }
.site-footer :focus-visible { outline-color: #fff; box-shadow: none; }
@media (min-width: 62rem) { .grid { grid-template-columns: 1.2fr 2.4fr auto; gap: 4rem; } }
</style>
