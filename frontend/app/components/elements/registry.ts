import ElAccordion from './ElAccordion.vue'
import ElArticleTeaser from './ElArticleTeaser.vue'
import ElChart from './ElChart.vue'
import ElColumns from './ElColumns.vue'
import ElContact from './ElContact.vue'
import ElCountdown from './ElCountdown.vue'
import ElCtaBanner from './ElCtaBanner.vue'
import ElDownloads from './ElDownloads.vue'
import ElEventCalendar from './ElEventCalendar.vue'
import ElEventManage from './ElEventManage.vue'
import ElEventTeaser from './ElEventTeaser.vue'
import ElForm from './ElForm.vue'
import ElGallery from './ElGallery.vue'
import ElHtml from './ElHtml.vue'
import ElKeyFigures from './ElKeyFigures.vue'
import ElLocations from './ElLocations.vue'
import ElLogin from './ElLogin.vue'
import ElMagazineList from './ElMagazineList.vue'
import ElMenu from './ElMenu.vue'
import ElNewsletter from './ElNewsletter.vue'
import ElNotice from './ElNotice.vue'
import ElOutages from './ElOutages.vue'
import ElPortal from './ElPortal.vue'
import ElQuote from './ElQuote.vue'
import ElSearch from './ElSearch.vue'
import ElSection from './ElSection.vue'
import ElStage from './ElStage.vue'
import ElSteps from './ElSteps.vue'
import ElTable from './ElTable.vue'
import ElTariffCalculator from './ElTariffCalculator.vue'
import ElTeaserCards from './ElTeaserCards.vue'
import ElText from './ElText.vue'
import ElTimeline from './ElTimeline.vue'
import ElVideo from './ElVideo.vue'

/** CType → component. "bleed" elements reach the edges of the window. */
export const registry = {
  header: { component: ElText },
  text: { component: ElText },
  textmedia: { component: ElText },
  table: { component: ElTable },
  html: { component: ElHtml },
  menu_pages: { component: ElMenu },
  menu_subpages: { component: ElMenu },
  menu_section: { component: ElMenu },
  menu_related_pages: { component: ElMenu },
  felogin_login: { component: ElLogin },
  form_formframework: { component: ElForm },
  fs_accordion: { component: ElAccordion },
  fs_article_teaser: { component: ElArticleTeaser },
  fs_chart: { component: ElChart },
  fs_columns_2: { component: ElColumns },
  fs_columns_3: { component: ElColumns },
  fs_section: { component: ElSection, bleed: true },
  fs_contact: { component: ElContact },
  fs_countdown: { component: ElCountdown },
  fs_cta_banner: { component: ElCtaBanner, bleed: true },
  fs_downloads: { component: ElDownloads },
  fs_gallery: { component: ElGallery },
  fs_key_figures: { component: ElKeyFigures },
  fs_locations: { component: ElLocations },
  fs_newsletter: { component: ElNewsletter },
  fs_notice: { component: ElNotice },
  fs_outage_ticker: { component: ElOutages },
  fs_quote: { component: ElQuote },
  fs_search: { component: ElSearch },
  fs_stage: { component: ElStage, bleed: true },
  fs_steps: { component: ElSteps },
  fs_tariff_calculator: { component: ElTariffCalculator },
  fs_teaser_cards: { component: ElTeaserCards },
  fs_timeline: { component: ElTimeline },
  fs_video: { component: ElVideo },
  fsevents_calendar: { component: ElEventCalendar },
  fsevents_manage: { component: ElEventManage },
  fsevents_teaser: { component: ElEventTeaser },
  fsmagazine_list: { component: ElMagazineList },
  fsservice_portal: { component: ElPortal },
}
