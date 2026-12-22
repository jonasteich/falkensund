/** JSON contract with TYPO3 (EXT:headless + fs_* extensions). Only fields the frontend reads. */
export interface Link { href: string, type: string, target: string | null, title: string | null, text: string }
export interface ImageFile {
  type: 'image', alt: string, url: string, width: number, height: number
  title: string | null, description: string | null, copyright: string | null
  srcset?: { url: string, width: number }[]
}
export interface FileItem { type: string, url: string, title: string | null, description: string | null, name: string, extension: string, mimeType: string, size: number }
export interface MenuItem { title: string, link: string, target?: string, active: 0 | 1, current: 0 | 1, abstract?: string | null, children?: MenuItem[] }
export interface LanguageItem { title: string, navigationTitle: string, link: string, languageId: number, active: 0 | 1, hreflang: string, available: 0 | 1 }
export interface Category { id: number, title: string }

/** The content of an element depends on its type. Each element component declares the part it uses. */
export interface ContentElement {
  id: number, type: string, colPos: number
  appearance: { layout: string, frameClass: string, spaceBefore: string, spaceAfter: string }
  // eslint-disable-next-line @typescript-eslint/no-explicit-any
  content: any
}
export interface Person { id: number, name: string, role: string, department: string, phone: string, email: string, image: ImageFile | null }

export interface ArticleTeaser {
  id: number, link: Link, title: string, subtitle: string, abstract: string | null, articleType: string
  publishedAt: string, image: ImageFile | null, categories: Category[]
}
export interface ArticleProperties { categories: Category[], articleType: string, publishedAt: string, author: Person | null, featured: boolean, related: ArticleTeaser[] }
export interface CampaignProperties {
  theme: string, claim: string, campaignEnd: string | null, hashtag: string
  goalTarget: number, goalCurrent: number, goalUnit: string, endedText: string, successor: Link | null
}
export interface CmsPage {
  id: number, type: 'Standard' | 'Article' | 'Campaign', slug: string, title: string, subtitle: string, abstract: string | null, updatedAt: string
  seo: { title: string, meta?: Record<string, string>[], link?: Record<string, string>[], htmlAttrs: { lang: string, dir: string | null } }
  breadcrumbs: MenuItem[]
  appearance: { backendLayout: string }
  content: Partial<Record<'colPos0' | 'colPos1' | 'colPos2' | 'colPos3', ContentElement[]>>
  i18n: LanguageItem[]
  media: ImageFile[]
  properties: ArticleProperties | CampaignProperties | ''
}
export interface SiteData {
  i18n: LanguageItem[]
  navigation: { main: MenuItem[], meta: MenuItem[], footer: MenuItem[] }
  site: { title: string, theme: string, phone: string, emergencyPhone: string, email: string, address: string, home: string, search: string, login: string, account: string }
  user?: { logged: boolean }
}

export interface EventTeaser {
  id: number, title: string, teaser: string, url: string, startsAt: string, endsAt: string, cancelled: boolean
  location: { name: string, address: string } | null, price: string, image: ImageFile | null, categories: Category[]
  registration: { state: 'open' | 'waitlist' | 'full' | 'closed', closesAt: string, capacity: number, free: number, maxSeats: number } | null
}
export interface PluginForm { action: string, fieldPrefix: string, hidden: Record<string, string> }
export interface EventDetail extends EventTeaser { description: string, calendarUrl: string, form: PluginForm | null }

export interface Outage {
  id: number, title: string, translated: boolean, commodity: string, kind: 'incident' | 'planned', state: string, description: string
  districts: string[], streets: string, startsAt: string, expectedEnd: string | null, resolvedAt: string | null
  updates: { at: string, message: string }[]
}
export interface OutageList { generatedAt: string, current: Outage[], planned: Outage[], resolved: Outage[] }
export interface Problem { status: number, code: string, detail?: string, errors?: Record<string, string[]> }

/** All elements of a page, containers opened. */
export function flattenElements(page: CmsPage): ContentElement[] {
  const walk = (elements: ContentElement[]): ContentElement[] => elements.flatMap((element) => [
    element,
    ...(Array.isArray(element.content?.columns) ? element.content.columns.flatMap((column: { elements: ContentElement[] }) => walk(column.elements)) : []),
  ])
  return walk(Object.values(page.content).flat())
}

/** A running campaign shows its content, an ended one only the result. */
export function hasEnded(campaign: CampaignProperties, now: Date): boolean {
  return campaign.campaignEnd !== null && new Date(campaign.campaignEnd) < now
}

/** Languages are part of the path, the default language has no prefix. */
export type Language = 'de' | 'en' | 'ls'
export function languageOf(path: string): { language: Language, prefix: string } {
  const segment = /^\/(en|leichte-sprache)(?=[/?#]|$)/.exec(path)?.[1]
  if (segment === 'en') return { language: 'en', prefix: '/en' }
  if (segment === 'leichte-sprache') return { language: 'ls', prefix: '/leichte-sprache' }
  return { language: 'de', prefix: '' }
}
