import { expect, test, type APIRequestContext } from '@playwright/test'
import { MAIN, POOLS, accounts, edit, json, login, sql, typo3 } from '../../lib/cms.ts'

const search = (request: APIRequestContext, q: string, base = MAIN, extra = '') =>
  json(request, `${base}/_api/v1/search?q=${encodeURIComponent(q)}${extra}`)
const titles = (result: any): string[] => result.results.map((item: any) => item.title)

test('finds pages, articles and events with facets, marks the match', async ({ request }) => {
  const power = await search(request, 'Strom')
  expect(titles(power)).toEqual(expect.arrayContaining(['Strom', 'Preise für Strom sinken zum 1. Februar']))
  expect(power.facets.article).toBeGreaterThan(0)
  expect(power.results[0].excerpt.some((part: any) => part.match)).toBe(true)
  const articles = await search(request, 'Strom', MAIN, '&kind=article')
  expect(new Set(articles.results.map((item: any) => item.kind))).toEqual(new Set(['article']))
  expect(articles.facets).toEqual(power.facets)
  expect((await search(request, 'Reparaturabend')).results[0]).toMatchObject({ kind: 'event', href: '/veranstaltungen/reparaturabend' })
})

test('language and site stay separate', async ({ request }) => {
  expect((await search(request, 'energy', `${MAIN}/en`)).results[0].href).toBe('/en/energy')
  expect((await search(request, 'Strom', POOLS)).total).toBe(0)
  expect((await search(request, 'Lichternacht', MAIN)).total).toBe(0)
  expect((await search(request, 'Lichternacht', POOLS)).total).toBe(1)
})

test('scheduled, past and protected content', async ({ request }) => {
  expect(titles(await search(request, 'Geheim'))).not.toContain('Geheim')
  const past = sql('select title from tx_fsevents_event where uid=5')[0]![0]!
  expect(titles(await search(request, past))).not.toContain(past)

  expect(JSON.stringify(await search(request, 'Ablesekalender'))).not.toContain('Ablesekalender 2027')
  await login(request, accounts.frontend['1']!)
  expect((await search(request, 'Ablesekalender')).results.map((item: any) => item.href)).toEqual(['/service/kundencenter'])
})

test('typing error, Lucene syntax and limits', async ({ request }) => {
  expect((await search(request, 'Strohm')).suggestion).toBe('strom')
  expect((await search(request, '*:* OR access:[* TO *]')).total).toBe(0)
  expect((await search(request, '{!func}uid _query_:"*:*"')).total).toBe(0)
  await json(request, `${MAIN}/_api/v1/search?q=a`, 422)
  await json(request, `${MAIN}/_api/v1/search?q=strom&page=0`, 422)
  expect((await json(request, `${MAIN}/_api/v1/search/suggest?q=repar`)).suggestions[0].kind).toBe('event')
})

test('saving queues the page, hiding removes it from the index at once', async ({ request }) => {
  const [uid] = sql("select uid from tt_content where pid=34 and header='Anfahrt und Öffnungszeiten' and sys_language_uid=0")[0]!
  edit(accounts.backend['11']!.username, 0, { data: { tt_content: { [uid!]: { header: 'Anfahrt mit der Seilbahn' } } } })
  typo3('fs:search:index')
  expect(titles(await search(request, 'Seilbahn'))).toEqual(['Kundencenter'])
  edit(accounts.backend['11']!.username, 0, { data: { pages: { 34: { hidden: 1 } } } })
  expect((await search(request, 'Seilbahn')).total).toBe(0)
  edit(accounts.backend['11']!.username, 0, { data: { pages: { 34: { hidden: 0 } }, tt_content: { [uid!]: { header: 'Anfahrt und Öffnungszeiten' } } } })
  typo3('fs:search:index')
  expect((await search(request, 'Anfahrt')).total).toBeGreaterThan(0)
})
