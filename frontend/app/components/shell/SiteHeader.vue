<script setup lang="ts">
import type { LanguageItem, SiteData } from '#shared/cms'

const props = defineProps<{ site: SiteData, languages?: LanguageItem[] }>()
const emit = defineEmits<{ navigate: [to: string] }>()
const route = useRoute()
const { t } = useLanguage()
const open = ref(false)
const expanded = ref<number | null>(null)
const root = useTemplateRef<HTMLElement>('root')

const main = computed(() => props.site.navigation.main)
const isActive = (link: string) => route.path === link || route.path.startsWith(`${link}/`)

/** The page knows its own translations, error pages only have the home pages. */
const languageLinks = computed(() => {
  const home = props.site.i18n
  // "Not available" keeps the visitor in the chosen language. An address with raw plugin parameters means: the record has no translation.
  return (props.languages ?? home).map((item) => ({ ...item, link: (item.available ? item.link : home.find((entry) => entry.languageId === item.languageId)?.link ?? '/').replace(/\?tx_.*$/, '') }))
})
const loginLink = computed(() => props.site.site.login)
const account = computed(() => (props.site.user?.logged ? t('account') : t('login')))
const accountLink = computed(() => (props.site.user?.logged ? props.site.site.account : loginLink.value))

function toggle(index: number) {
  expanded.value = expanded.value === index ? null : index
}
function escape() {
  if (expanded.value !== null) {
    const button = root.value?.querySelectorAll<HTMLButtonElement>('.menu-toggle')[expanded.value]
    expanded.value = null
    button?.focus()
  } else if (open.value) {
    open.value = false
    root.value?.querySelector<HTMLButtonElement>('.burger')?.focus()
  }
}
function leaveMenu(event: FocusEvent) {
  if (!(event.currentTarget as HTMLElement).contains(event.relatedTarget as Node | null)) expanded.value = null
}
function onClick(event: MouseEvent) {
  const link = (event.target as Element).closest('a')
  if (link) {
    open.value = false
    expanded.value = null
    // On the error page the router stays on the failed address: it has to be cleared first.
    const href = link.getAttribute('href')
    if (href?.startsWith('/') && useError().value) {
      event.preventDefault()
      emit('navigate', href)
    }
  }
}
</script>

<template>
  <header ref="root" class="site-header" @keydown.esc="escape" @click="onClick">
    <div class="wrap top">
      <SmartLink :to="site.site.home" class="brand">
        <svg viewBox="0 0 44 44" aria-hidden="true">
          <template v-if="site.site.theme === 'baeder'"><circle cx="22" cy="13" r="7" fill="var(--signal)" /><path d="M3 26c6-6 12-6 19 0s13 6 19 0M3 36c6-6 12-6 19 0s13 6 19 0" fill="none" stroke="var(--petrol)" stroke-width="6" stroke-linecap="round" /></template>
          <template v-else><path d="M22 2v14c0 8-6 8-10 8H2M32 2v22c0 8-6 10-10 10H2" fill="none" stroke="var(--petrol)" stroke-width="6" /><path d="M42 2v32c0 6-4 8-8 8H2" fill="none" stroke="var(--signal)" stroke-width="6" /></template>
        </svg>
        <span>{{ site.site.title }}</span>
      </SmartLink>

      <nav class="meta" :aria-label="t('metaNavigation')" :hidden="!site.navigation.meta.length && !loginLink">
        <ul class="plain-list">
          <li v-for="item in site.navigation.meta" :key="item.link"><SmartLink :to="item.link">{{ item.title }}</SmartLink></li>
          <li v-if="loginLink"><SmartLink :to="accountLink">{{ account }}</SmartLink></li>
        </ul>
      </nav>
      <nav v-if="languageLinks.length > 1" class="languages" :aria-label="t('language')">
        <ul class="plain-list">
          <li v-for="item in languageLinks" :key="item.languageId">
            <SmartLink :to="item.link" :hreflang="item.hreflang" :lang="item.hreflang.slice(0, 2)" :aria-current="item.active ? 'true' : undefined">{{ item.navigationTitle || item.title }}</SmartLink>
          </li>
        </ul>
      </nav>
      <button class="burger" type="button" :aria-expanded="open" aria-controls="main-menu" @click="open = !open">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="open ? 'M5 5l14 14M19 5 5 19' : 'M3 6h18M3 12h18M3 18h18'" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" /></svg>
        {{ open ? t('close') : t('menu') }}
      </button>
    </div>

    <div id="main-menu" :class="['bar', { 'bar--open': open }]">
      <div class="wrap bar-inner">
        <nav :aria-label="t('mainNavigation')">
          <ul class="plain-list main">
            <li v-for="(item, index) in main" :key="item.link" :class="{ active: isActive(item.link) }" @focusout="leaveMenu">
              <template v-if="item.children?.length">
                <button class="menu-toggle" type="button" :aria-expanded="expanded === index" :aria-controls="`menu-${index}`" @click="toggle(index)">{{ item.title }}</button>
                <div v-show="expanded === index" :id="`menu-${index}`" class="panel">
                  <SmartLink :to="item.link" class="panel-lead"><strong>{{ item.title }}</strong><span v-if="item.abstract">{{ item.abstract }}</span></SmartLink>
                  <ul class="plain-list">
                    <li v-for="child in item.children" :key="child.link"><SmartLink :to="child.link">{{ child.title }}</SmartLink></li>
                  </ul>
                </div>
              </template>
              <SmartLink v-else :to="item.link" class="menu-link">{{ item.title }}</SmartLink>
            </li>
          </ul>
          <!-- Wide screens show these links in the first row -->
          <ul class="plain-list meta-small">
            <li v-for="item in site.navigation.meta" :key="item.link"><SmartLink :to="item.link">{{ item.title }}</SmartLink></li>
            <li v-if="loginLink"><SmartLink :to="accountLink">{{ account }}</SmartLink></li>
          </ul>
        </nav>
        <SmartLink v-if="site.site.search" :to="site.site.search" class="search">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4a6 6 0 1 0 0 12 6 6 0 0 0 0-12zM15 15l6 6" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" /></svg>
          {{ t('search') }}
        </SmartLink>
      </div>
    </div>
  </header>
</template>

<style scoped>
.site-header { position: relative; z-index: 10; background: var(--paper); border-bottom: 1px solid var(--line); }
.top { display: flex; align-items: center; gap: 0.5rem 2rem; padding-block: 0.9rem; }
.brand { display: flex; align-items: center; gap: 0.75rem; margin-right: auto; color: var(--ink); font: 600 1.4rem/1.05 var(--display); text-decoration: none; }
.brand svg { width: 2.6rem; height: 2.6rem; }
.meta ul, .languages ul { display: flex; gap: 1.25rem; }
.meta a, .languages a { display: inline-block; padding-block: 0.35rem; color: var(--ink); text-decoration: none; font-size: var(--step--1); }
.meta a:hover, .languages a:hover { text-decoration: underline; }
.languages { padding-left: 2rem; border-left: 1px solid var(--line); }
.languages [aria-current] { font-weight: 700; box-shadow: inset 0 -3px var(--signal); }
.bar-inner { display: flex; align-items: center; justify-content: space-between; }
.main { display: flex; gap: 0.35rem; margin-left: -0.9rem; }
.menu-toggle, .menu-link { display: block; padding: 0.7rem 0.9rem 0.8rem; border: 0; background: none; color: var(--ink); font: 600 1.2rem/1.2 var(--display); text-decoration: none; box-shadow: inset 0 0 var(--ink); }
.menu-toggle:hover, .menu-link:hover, .menu-toggle[aria-expanded='true'] { box-shadow: inset 0 -5px var(--line); }
.active > :is(.menu-toggle, .menu-link) { box-shadow: inset 0 -5px var(--petrol); }
.search { display: flex; align-items: center; gap: 0.5rem; padding-block: 0.7rem; color: var(--ink); font: 600 1.1rem/1.2 var(--display); text-decoration: none; }
.search svg, .burger svg { width: 1.35rem; height: 1.35rem; fill: none; }
.burger, .meta-small { display: none; }
.meta[hidden] + .languages { border: 0; }

.panel a { color: #fff; text-decoration: none; }
.panel a:hover { text-decoration: underline; text-decoration-thickness: 2px; }
.panel-lead { display: grid; gap: 0.5rem; }
.panel-lead strong { font: 600 var(--step-2)/1.1 var(--display); }
@media (min-width: 62rem) {
  .panel { position: absolute; inset: 100% 0 auto; display: grid; grid-template-columns: 1fr 2fr; gap: 3rem; padding: 2.5rem max(var(--gutter), (100vw - var(--wide)) / 2) 3rem; background: var(--petrol); color: #fff; }
  .panel ul { columns: 2; column-gap: 3rem; }
  .panel li a { display: block; padding: 0.6rem 0 0.6rem 1.75rem; font: 600 1.25rem/1.25 var(--display); position: relative; }
  .panel li a::before { content: ''; position: absolute; left: 0; top: 0.8rem; width: 0.95rem; height: 0.95rem; border: 4px solid var(--signal); border-radius: 50%; }
}
@media (max-width: 61.99rem) {
  .burger { display: inline-flex; align-items: center; gap: 0.5rem; min-height: 2.75rem; padding: 0.4rem 1rem; border: 2px solid var(--ink); border-radius: 999px; background: none; font: 600 1.05rem/1 var(--display); }
  .top { flex-wrap: wrap; }
  .meta, .languages { order: 3; }
  .languages { padding: 0; border: 0; }
  .meta { display: none; }
  .meta-small { display: grid; grid-template-columns: 1fr 1fr; padding-block: 1rem 0.5rem; border-top: 1px solid var(--line); }
  .meta-small a { display: block; padding-block: 0.6rem; color: var(--ink); }
  .bar { display: none; padding-bottom: 1.5rem; }
  .bar--open { display: block; }
  .bar-inner { display: block; }
  .main { display: block; margin: 0; }
  .main > li { border-top: 1px solid var(--line); }
  .menu-toggle, .menu-link { width: 100%; padding: 1rem 0; text-align: left; font-size: 1.35rem; box-shadow: none !important; }
  .panel { padding: 0 0 1rem 1rem; }
  .panel a { display: block; padding: 0.55rem 0; color: var(--ink); }
  .panel-lead strong { font-size: 1.15rem; }
  .panel-lead span { display: none; }
}
@media (max-width: 30rem) { .top { gap: 0.4rem 0.5rem; } .brand { gap: 0.5rem; font-size: 1.15rem; } .brand svg { width: 2.2rem; height: 2.2rem; } .languages { flex-basis: 100%; } .languages ul { gap: 0.9rem; } }
</style>
