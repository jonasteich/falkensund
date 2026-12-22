import { expect, test } from '@playwright/test'
import { MAIN, accounts, edit, elements, json, sql } from '../../lib/cms.ts'

const EDITOR = accounts.backend['10']!.username
const CHIEF = accounts.backend['11']!.username
const CONTROL_ROOM = accounts.backend['12']!.username
const POOL_EDITOR = accounts.backend['13']!.username

const TRANSLATOR = accounts.backend['14']!.username

const content = (pid: number, language = 0) =>
  Number(sql(`select uid from tt_content where pid=${pid} and sys_language_uid=${language} and t3ver_wsid=0 and CType='fs_stage' order by uid limit 1`)[0]![0])
const errors = (saved: { errors: object }) => Object.values(saved.errors)

test('editor works in the workspace only, chief editor publishes', async ({ request }) => {
  const uid = content(31)
  const stage = async () => elements(await json(request, `${MAIN}/service/kontakt`), 'fs_stage')[0].content.header
  const before = await stage()
  const change = { data: { tt_content: { [uid]: { header: 'Schreiben Sie uns gern' } } } }

  expect(edit(EDITOR, 0, change).workspace).toBe('denied')
  expect(errors(edit(EDITOR, 1, change))).toEqual([])
  expect(await stage()).toBe(before)

  const version = Number(sql(`select uid from tt_content where t3ver_oid=${uid} and t3ver_wsid=1`)[0]![0])
  const publish = { cmd: { tt_content: { [uid]: { version: { action: 'publish', swapWith: version } } } } }
  expect(errors(edit(EDITOR, 1, publish))).not.toEqual([])
  expect(await stage()).toBe(before)

  // "publish_access = 1": even the owner publishes only what has reached the stage "Ready to publish"
  expect(errors(edit(CHIEF, 1, publish))).not.toEqual([])
  expect(errors(edit(CHIEF, 1, { cmd: { tt_content: { [version]: { version: { action: 'setStage', stageId: -10 } } } } }))).toEqual([])
  expect(errors(edit(EDITOR, 1, publish))).not.toEqual([])
  expect(errors(edit(CHIEF, 1, publish))).toEqual([])
  expect(await stage()).toBe('Schreiben Sie uns gern')
  expect(errors(edit(CHIEF, 0, { data: { tt_content: { [uid]: { header: before } } } }))).toEqual([])
  expect(await stage()).toBe(before)
})

test('pool editor: own site only, both languages', () => {
  expect(errors(edit(POOL_EDITOR, 0, { data: { tt_content: { [content(500)]: { subheader: 'Neu' } } } }))).toEqual([])
  expect(errors(edit(POOL_EDITOR, 0, { data: { tt_content: { [content(500, 1)]: { subheader: 'New' } } } }))).toEqual([])
  expect(errors(edit(POOL_EDITOR, 0, { data: { tt_content: { [content(31)]: { subheader: 'Fremd' } } } }))).not.toEqual([])
  expect(edit(POOL_EDITOR, 1, {}).workspace).toBe('denied')
  expect(sql("select count(*) from tt_content where subheader='Fremd'")[0]![0]).toBe('0')
})

test('translator: translations yes, original no', () => {
  const change = (language: number) => ({ data: { tt_content: { [content(31, language)]: { subheader: `Sprache ${language}` } } } })
  expect(errors(edit(TRANSLATOR, 1, change(1)))).toEqual([])
  expect(errors(edit(TRANSLATOR, 1, change(2)))).toEqual([])
  expect(errors(edit(TRANSLATOR, 1, change(0)))).not.toEqual([])
  expect(edit(TRANSLATOR, 0, change(1)).workspace).toBe('denied')
  expect(sql("select count(*) from tt_content where subheader='Sprache 0'")[0]![0]).toBe('0')
})

test('control room: outages yes, pages and content no', async ({ request }) => {
  const saved = edit(CONTROL_ROOM, 0, {
    data: { tx_fsservice_outage: { NEW1: { pid: 202, title: 'Trafo defekt', commodity: 'power', state: 'reported', starts_at: Math.floor(Date.now() / 1000) - 60 } } },
  })
  expect(errors(saved)).toEqual([])
  expect((await json(request, `${MAIN}/_api/v1/outages`)).current.map((item: any) => item.title)).toContain('Trafo defekt')
  expect(errors(edit(CONTROL_ROOM, 0, { cmd: { tx_fsservice_outage: { [saved.ids.NEW1!]: { delete: 1 } } } }))).toEqual([])
  expect((await json(request, `${MAIN}/_api/v1/outages`)).current.map((item: any) => item.title)).not.toContain('Trafo defekt')

  expect(errors(edit(CONTROL_ROOM, 0, { data: { pages: { 31: { title: 'X' } } } }))).not.toEqual([])
  expect(errors(edit(CONTROL_ROOM, 0, { data: { tt_content: { [content(31)]: { header: 'X' } } } }))).not.toEqual([])
})

test('editors cannot create plugins, raw HTML or pages of foreign types', () => {
  for (const type of ['html', 'fsservice_portal', 'felogin_login']) {
    const saved = edit(EDITOR, 1, { data: { tt_content: { NEW1: { pid: 31, CType: type, header: 'x' } } } })
    const uid = saved.ids?.NEW1
    if (uid) expect(sql(`select CType from tt_content where uid=${uid}`)[0]![0]).not.toBe(type)
    else expect(errors(saved)).not.toEqual([])
  }
})
