import { expect, test, type APIRequestContext } from '@playwright/test'
import { MAIN, POOLS, accounts, clearMails, elements, json, mailCount, mailTo, sql, typo3 } from '../../lib/cms.ts'

type Form = { link: { href: string }; form: { api: any; elements: any[] } }
const contactForm = async (request: APIRequestContext): Promise<Form> =>
  elements(await json(request, `${MAIN}/service/kontakt`), 'form_formframework')[0].content

async function send(request: APIRequestContext, form: Form, values: Record<string, string>) {
  const body: Record<string, string> = {}
  for (const field of form.form.elements) {
    if (field.name) body[field.name] = values[field.identifier] ?? String(field.value ?? field.defaultValue ?? '')
    if (field.type === 'Honeypot') body[field.name] = values.honeypot ?? ''
  }
  const response = await request.post(MAIN + form.link.href, { form: body })
  expect(response.status()).toBe(200)
  return elements(await response.json(), 'form_formframework')[0].content
}

test('contact form: condition, back-end validation, mails', async ({ request }) => {
  await clearMails(request)
  const first = await contactForm(request)
  const invalid = await send(request, first, { topic: '', message: '' })
  expect(Object.keys(invalid.form.api.errors)).toEqual(expect.arrayContaining(['topic', 'message']))

  const second = await send(request, await contactForm(request), { topic: 'moving', movingDate: '2027-02-01', message: 'Wir ziehen um.' })
  expect(second.form.api.page.current).toBe(1)
  const wrong = await send(request, second, { name: 'Tomma Brandt', email: 'keine-adresse', customerNumber: '12', privacy: '1' })
  expect(Object.keys(wrong.form.api.errors)).toEqual(expect.arrayContaining(['email', 'customerNumber']))
  const done = await send(request, wrong, { name: 'Tomma Brandt', email: 'form@test.example', customerNumber: '12345678', privacy: '1' })
  expect(done.form.api.status).toBe('success')
  expect((await mailTo(request, 'service@falkensund.example', /Kontaktformular/)).text).toContain('Wir ziehen um.')
})

test('contact form: a filled honeypot sends nothing', async ({ request }) => {
  await clearMails(request)
  const second = await send(request, await contactForm(request), { topic: 'other', message: 'Spam', honeypot: 'http://spam.example' })
  await send(request, second, { name: 'Bot', email: 'bot@test.example', privacy: '1', honeypot: 'x' })
  await new Promise((resolve) => setTimeout(resolve, 1500))
  expect(await mailCount(request, 'service@falkensund.example')).toBe(0)
})

test('forgotten password: same answer for unknown accounts, link leads to the website', async ({ request }) => {
  await clearMails(request)
  const ask = async (username: string) => {
    const { recovery } = elements(await json(request, `${MAIN}/anmelden`), 'felogin_login')[0].content.data
    const page = await json(request, MAIN + (recovery.href ?? recovery))
    const { form } = elements(page, 'felogin_login')[0].content.data
    const body: Record<string, string> = {}
    for (const field of form.elements) if (field.name) body[field.namespace ? `${field.namespace}[${field.name}]` : field.name] = field.type === 'text' || field.type === 'email' ? username : String(field.value ?? '')
    const response = await request.post(MAIN + form.action, { form: body, maxRedirects: 0 })
    return [response.status(), response.headers()['location']]
  }
  const known = await ask(accounts.frontend['1']!.username)
  expect(known).toEqual([303, expect.stringContaining('https://falkensund.localhost/anmelden')])
  expect(await ask('unbekannt@kundschaft.example')).toEqual(known)
  const mail = await mailTo(request, accounts.frontend['1']!.username, /./)
  expect(mail.text).toContain('https://falkensund.localhost/anmelden')
  expect(await mailCount(request, 'unbekannt@kundschaft.example')).toBe(0)
})

test('sitemap contains public pages and events of the own site with frontend addresses', async ({ request }) => {
  for (const [base, frontend, own, foreign] of [
    [MAIN, 'https://falkensund.localhost', '/veranstaltungen/reparaturabend', '/sauna'],
    [POOLS, 'https://falkensund-baeder.localhost', '/kurse/lichternacht-sauna', '/veranstaltungen'],
  ] as const) {
    const index = await (await request.get(`${base}/sitemap.xml`)).text()
    const parts = [...index.matchAll(/<loc>([^<]+)<\/loc>/g)].map((match) => match[1]!.replaceAll('&amp;', '&'))
    expect(parts.length).toBeGreaterThan(1)
    let all = ''
    for (const part of parts) all += await (await request.get(part.replace(frontend, base))).text()
    expect(all).toContain(`<loc>${frontend}${own}</loc>`)
    expect(all).not.toContain(foreign)
    expect(all).not.toContain('mein-konto')
    expect(all).not.toContain('geheim')
  }
})

test('scheduler tasks run without failure', () => {
  for (const [uid] of sql('select uid from tx_scheduler_task where deleted=0')) typo3('scheduler:run', '--task', uid!, '--force')
  expect(sql("select tasktype, lastexecution_failure from tx_scheduler_task where lastexecution_failure is not null and lastexecution_failure<>''")).toEqual([])
})
