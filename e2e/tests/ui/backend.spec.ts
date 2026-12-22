import { expect, test, type Browser, type FrameLocator, type Page } from '@playwright/test'
import { accounts, edit } from '../../lib/cms.ts'

/** The backend as the people of each group see it. */
async function login(browser: Browser, username: string): Promise<Page> {
  const account = Object.values(accounts.backend).find((entry) => entry.username === username)!
  const page = await (await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: 1500, height: 950 } })).newPage()
  await page.goto('https://falkensund-cms.localhost/typo3/')
  await page.locator('#t3-username').fill(account.username)
  await page.locator('#t3-password').fill(account.password)
  await page.locator('#t3-login-submit').click()
  await page.waitForSelector('.modulemenu')
  return page
}

async function open(page: Page, module: string, parameters = ''): Promise<FrameLocator> {
  await page.waitForFunction(() => (window as any).TYPO3?.ModuleMenu?.App)
  await page.evaluate(([name, args]) => (window as any).TYPO3.ModuleMenu.App.showModule(name, args), [module, parameters])
  return page.frameLocator('#typo3-contentIframe')
}

const modules = (page: Page) => page.locator('.modulemenu [data-modulemenu-identifier]').evaluateAll((items) => items.map((item) => (item as HTMLElement).dataset.modulemenuIdentifier))

test('every group sees its own modules only', async ({ browser }) => {
  const [outages, pool, editor] = await Promise.all(['stoerungsdienst', 'baeder', 'redaktion'].map((name) => login(browser, name)))
  expect(await modules(outages!)).toEqual(['dashboard', 'content', 'fs_service_outages'])
  expect(await modules(pool!)).toContain('fs_events_registrations')
  expect(await modules(pool!)).not.toContain('fs_service_outages')
  expect(await modules(editor!)).toContain('workspaces_publish')
  expect(await modules(editor!)).not.toContain('fs_events_registrations')
})

test('pool staff sees registrations of the pools only', async ({ browser }) => {
  const page = await login(browser, 'baeder')
  const module = await open(page, 'fs_events_registrations')
  await expect(module.getByText('Kraulkurs für Erwachsene')).toBeVisible()
  await expect(module.getByText('Führung durch das Alte Wasserwerk')).toHaveCount(0)
  await module.getByRole('row', { name: /Kraulkurs/ }).getByRole('link', { name: 'Anmeldungen zeigen' }).click()
  await expect(module.getByText('Kraulkurs für Erwachsene').first()).toBeVisible()
  const [download] = await Promise.all([page.waitForEvent('download'), module.getByRole('button', { name: 'CSV exportieren' }).click()])
  expect(download.suggestedFilename()).toMatch(/^anmeldungen-\d+\.csv$/)
})

test('update from the outage centre is public at once', async ({ browser, page: visitor }) => {
  const message = `Zwischenstand ${Date.now()}`
  await visitor.goto('/netze/stoerungen')
  const page = await login(browser, 'stoerungsdienst')
  await expect(page.frameLocator('#typo3-contentIframe').getByText('Stromausfall in der nördlichen Altstadt')).toBeVisible()
  const module = await open(page, 'fs_service_outages')
  const card = module.locator('.card', { hasText: 'Stromausfall in der nördlichen Altstadt' })
  await card.locator('input[name=message]').fill(message)
  await card.getByRole('button', { name: 'Zwischenstand posten' }).click()
  await expect(module.getByText('Die Änderung ist jetzt öffentlich')).toBeVisible()
  await expect(visitor.getByText(message)).toBeVisible({ timeout: 15_000 })
})

test('preview link shows the draft to people without an account', async ({ browser, page: visitor }) => {
  const title = `Service Entwurf ${Date.now()}`
  expect(edit('redaktion', 1, { data: { pages: { 30: { title, nav_title: title } } } }).errors).toEqual({})
  const page = await login(browser, 'redaktion')
  const module = await open(page, 'workspaces_publish', 'id=30')
  await module.getByRole('button', { name: 'Seitenvorschaulinks erstellen' }).click()
  const link = page.locator('a[href*="ADMCMD_prev"]').first()
  await expect(link).toHaveAttribute('href', /^https:\/\/falkensund\.localhost\/service\?ADMCMD_prev=/)
  const url = (await link.getAttribute('href'))!

  await visitor.goto('/service')
  await expect(visitor).not.toHaveTitle(new RegExp(title))
  await visitor.goto(url)
  await expect(visitor).toHaveTitle(new RegExp(title))
  // The preview stays on while clicking through the website.
  await visitor.goto('/')
  await expect(visitor.getByRole('banner').getByRole('button', { name: title })).toBeAttached()
  // Everybody else still gets the live version, nothing of the draft may end up in a cache.
  const other = await (await browser.newContext({ ignoreHTTPSErrors: true })).newPage()
  await other.goto('https://falkensund.localhost/service')
  expect(await other.content()).not.toContain(title)
})
