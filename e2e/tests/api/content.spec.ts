import { expect, test } from '@playwright/test'
import { MAIN, POOLS, elements, json } from '../../lib/cms.ts'

test('scheduled article stays invisible until its date', async ({ request }) => {
  await json(request, `${MAIN}/magazin/geheim`, 404)
  const list = elements(await json(request, `${MAIN}/magazin`), 'fsmagazine_list')[0].content.data
  expect(list.items.map((item: any) => item.title)).not.toContain('Geheim bis nächste Woche')
  expect(await (await request.get(`${MAIN}/feed.xml`)).text()).not.toContain('Geheim')
  expect(await (await request.get(`${MAIN}/sitemap.xml?sitemap=pages`)).text()).not.toContain('geheim')
})

test('cached list ends when the next article is due', async ({ request }) => {
  const response = await request.get(`${MAIN}/magazin`)
  const maxAge = Number(/max-age=(\d+)/.exec(response.headers()['cache-control'] ?? '')?.[1] ?? 0)
  expect(maxAge).toBeLessThanOrEqual(86_400)
})

test('strict language: no German page under /en/', async ({ request }) => {
  await json(request, `${MAIN}/en/magazin/neue-azubis`, 404)
  await json(request, `${POOLS}/en/sauna`, 404)
  const list = elements(await json(request, `${MAIN}/en/magazine`), 'fsmagazine_list')[0].content.data
  expect(list.items.map((item: any) => item.title)).not.toContain('Neue Azubis in der Leitwarte')
})

test('plain language falls back to German', async ({ request }) => {
  const page = await json(request, `${MAIN}/leichte-sprache/`)
  expect(elements(page, 'fs_stage')[0].content.header).toBe('Wir sind für Sie da')
  expect(elements(page, 'fs_key_figures')[0].content.header).toBe('Falkensund in Zahlen')
  expect((await json(request, `${MAIN}/leichte-sprache/energie/strom`)).title).toBe('Strom')
})

test('sites do not share content', async ({ request }) => {
  const pools = await json(request, `${POOLS}/kurse`)
  const titles = elements(pools, 'fsevents_calendar')[0].content.data.items.map((item: any) => item.title)
  expect(titles).toContain('Kraulkurs für Erwachsene')
  expect(titles).not.toContain('Führung durch das Alte Wasserwerk')
  await json(request, `${POOLS}/kurse/fuehrung-altes-wasserwerk`, 404)
  await json(request, `${POOLS}/magazin`, 404)
  await json(request, `${POOLS}/_api/v1/outages`, 404)
})

test('protected page answers 403 as JSON and tells about the login', async ({ request }) => {
  expect(await json(request, `${MAIN}/mein-konto`, 403)).toMatchObject({ type: 'Error', loginRequired: true })
})

test('campaign carries its end, also when it is over', async ({ request }) => {
  const ended = await json(request, `${MAIN}/winterwette`)
  expect(Date.parse(ended.properties.campaignEnd)).toBeLessThan(Date.now())
  expect(ended.properties.successor.href).toBe('/heizt-um')
})

test('outages: running, planned, resolved; translation marked as missing', async ({ request }) => {
  const outages = await json(request, `${MAIN}/en/_api/v1/outages`)
  expect(outages.current.map((item: any) => item.title)).toContain('Power cut in the northern old town')
  expect(outages.planned[0]).toMatchObject({ translated: false, kind: 'planned' })
  expect(outages.resolved).toHaveLength(1)
})

test('tariffs: only valid ones, consumption range, supply area', async ({ request }) => {
  const quote = (query: string, status = 200) => json(request, `${MAIN}/_api/v1/tariffs/quote?${query}`, status)
  const names = async (query: string) => (await quote(query)).offers.map((offer: any) => offer.name)
  expect(await names('commodity=power&consumption=3000&zip=24599')).toEqual(['Falkenstrom Grün', 'Falkenstrom Basis'])
  expect(await names('commodity=power&consumption=6000&zip=24599')).toContain('Falkenstrom Nacht')
  expect(await names('commodity=power&consumption=6000&zip=24599')).not.toContain('Falkenstrom Basis')
  expect((await quote('commodity=power&consumption=3000&zip=10115')).available).toBe(false)
  await quote('commodity=coal&consumption=3000&zip=24599', 422)
  await quote('commodity=power&consumption=-1&zip=24599', 422)
})

test('redirects: running, moved with regular expression, expired', async ({ request }) => {
  const location = async (path: string) => {
    const response = await request.get(`https://falkensund.localhost${path}`, { maxRedirects: 0 })
    return [response.status(), response.headers()['location']]
  }
  expect(await location('/strom')).toEqual([301, '/energie/strom'])
  expect(await location('/news/fuenf-spartipps')).toEqual([301, '/magazin/fuenf-spartipps'])
  expect((await location('/aktion'))[0]).toBe(404)
})
