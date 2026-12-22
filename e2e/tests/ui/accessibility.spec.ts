import AxeBuilder from '@axe-core/playwright'
import { expect, test } from '@playwright/test'

const POOLS = 'https://falkensund-baeder.localhost'
const PAGES = [
  '/', '/energie', '/energie/strom', '/energie/fernwaerme', '/netze/glasfaser', '/netze/stoerungen', '/service', '/service/kontakt', '/service/newsletter', '/service/kundencenter',
  '/magazin', '/magazin/drei-haeuser-eine-waermepumpe', '/veranstaltungen', '/veranstaltungen/fuehrung-altes-wasserwerk', '/heizt-um', '/winterwette', '/anmelden', '/suche?q=strom', '/ueber-uns',
  '/en', '/en/energy', '/leichte-sprache', '/gibt-es-nicht', `${POOLS}/`, `${POOLS}/preise`, `${POOLS}/kurse`, `${POOLS}/en`,
]

for (const [name, viewport] of [['desktop', { width: 1280, height: 900 }], ['phone', { width: 360, height: 740 }]] as const) {
  test.describe(name, () => {
    test.use({ viewport, reducedMotion: 'reduce' })
    test.describe.configure({ mode: 'parallel' })
    for (const path of PAGES) {
      test(`${path}: axe, one h1, no overflow, no console error`, async ({ page }) => {
        const problems: string[] = []
        page.on('console', (message) => {
          if (['error', 'warning'].includes(message.type()) && !message.text().includes('status of 404')) problems.push(message.text())
        })
        page.on('pageerror', (error) => problems.push(error.message))
        await page.goto(path, { waitUntil: 'load' })
        await expect(page.locator('h1')).toHaveCount(1)
        await expect(page).toHaveTitle(/\S/)
        const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice']).analyze()
        expect(violations.map((violation) => `${violation.id}: ${violation.nodes.map((node) => node.target.join(' ')).slice(0, 4).join(' | ')}`)).toEqual([])
        expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(0)
        expect(problems).toEqual([])
      })
    }
  })
}
