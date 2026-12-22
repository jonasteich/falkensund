import { expect, test } from '@playwright/test'
import { MAIN, POOLS, clearMails, elements, json, mailCount, mailTo, register, sql, token, typo3 } from '../../lib/cms.ts'

const TOUR = '/veranstaltungen/fuehrung-altes-wasserwerk'
const TALK = '/veranstaltungen/waermepumpe-im-altbau'
const eventOf = async (request: any, base: string, path: string) => elements(await json(request, base + path), 'fsevents_calendar')[0].content.data.event

test.beforeEach(async ({ request }) => {
  sql('delete from tx_fsevents_registration')
  typo3('cache:flush')
  await clearMails(request)
})

test('double opt-in: pending, confirm by POST only, second click is harmless', async ({ request }) => {
  const response = await register(request, MAIN, TALK, { email: 'anna@test.example', seats: '2' })
  expect(response.status()).toBe(202)
  const link = token((await mailTo(request, 'anna@test.example', /./)).text)
  const api = `${MAIN}/_api/v1/event-registrations/${link}`
  expect((await json(request, api)).status).toBe('pending')
  expect((await json(request, api)).status).toBe('pending')
  expect((await json(request, `${api}/confirm`, 405)).code).toBe('method-not-allowed')
  for (let i = 0; i < 2; i++) {
    const confirmed = await request.post(`${api}/confirm`, { data: {} })
    expect((await confirmed.json()).status).toBe('confirmed')
  }
  expect((await eventOf(request, MAIN, TALK)).registration.free).toBe(38)
})

test('manipulated token and token on the other site are unknown', async ({ request }) => {
  await register(request, MAIN, TALK, { email: 'bert@test.example' })
  const link = token((await mailTo(request, 'bert@test.example', /./)).text)
  const forged = link.slice(0, -1) + (link.endsWith('0') ? '1' : '0')
  await json(request, `${MAIN}/_api/v1/event-registrations/${forged}`, 404)
  expect((await request.post(`${POOLS}/_api/v1/event-registrations/${link}/confirm`, { data: {} })).status()).toBe(404)
  expect((await json(request, `${MAIN}/_api/v1/event-registrations/${link}`)).status).toBe('pending')
})

test('last seats: five people at the same time, three seats', async ({ request }) => {
  const form = (await eventOf(request, MAIN, TOUR)).form
  const people = [1, 2, 3, 4, 5].map((n) => `gleichzeitig${n}@test.example`)
  const answers = await Promise.all(people.map((email) => register(request, MAIN, TOUR, { email }, form)))
  expect(answers.map((answer) => answer.status())).toEqual([202, 202, 202, 202, 202])
  const links = await Promise.all(people.map(async (email) => token((await mailTo(request, email, /./)).text)))
  const states = await Promise.all(
    links.map(async (link) => (await (await request.post(`${MAIN}/_api/v1/event-registrations/${link}/confirm`, { data: {} })).json()).status),
  )
  expect(states.toSorted()).toEqual(['confirmed', 'confirmed', 'confirmed', 'waitlisted', 'waitlisted'])
  expect((await eventOf(request, MAIN, TOUR)).registration).toMatchObject({ free: 0, state: 'waitlist' })

  // One cancels: exactly one person moves up and gets a mail.
  const leaving = links[states.indexOf('confirmed')]
  await request.post(`${MAIN}/_api/v1/event-registrations/${leaving}/cancel`, { data: {} })
  const after = await Promise.all(links.map(async (link) => (await json(request, `${MAIN}/_api/v1/event-registrations/${link}`)).status))
  expect(after.toSorted()).toEqual(['cancelled', 'confirmed', 'confirmed', 'confirmed', 'waitlisted'])
})

test('same address twice: one registration, no hint for strangers', async ({ request }) => {
  const form = (await eventOf(request, MAIN, TALK)).form
  const answers = await Promise.all([1, 2, 3].map(() => register(request, MAIN, TALK, { email: 'doppelt@test.example' }, form)))
  expect(answers.map((answer) => answer.status())).toEqual([202, 202, 202])
  expect(sql("select count(*) from tx_fsevents_registration where email='doppelt@test.example'")[0]![0]).toBe('1')
})

test('closed: past and cancelled event, also with a form fetched earlier', async ({ request }) => {
  const form = (await eventOf(request, MAIN, TALK)).form
  for (const slug of ['infoabend-glasfaser-nordufer', 'baustellenrundgang-waermenetz']) {
    const action = form.action.replace('waermepumpe-im-altbau', slug)
    const response = await register(request, MAIN, '', { email: 'spaet@test.example' }, { ...form, action })
    expect([404, 409], slug).toContain(response.status())
  }
  expect(await mailCount(request, 'spaet@test.example')).toBe(0)
})

test('expired confirmation link', async ({ request }) => {
  await register(request, MAIN, TALK, { email: 'spaet2@test.example' })
  const link = token((await mailTo(request, 'spaet2@test.example', /./)).text)
  sql("update tx_fsevents_registration set expires_at=unix_timestamp()-10 where email='spaet2@test.example'")
  expect((await json(request, `${MAIN}/_api/v1/event-registrations/${link}`)).status).toBe('expired')
  const confirm = await request.post(`${MAIN}/_api/v1/event-registrations/${link}/confirm`, { data: {} })
  expect(confirm.status()).toBe(409)
})

test('validation: fields, seats above limit, missing consent', async ({ request }) => {
  const invalid = await register(request, MAIN, TALK, { email: 'kein-mail', firstName: '', privacyAccepted: '0' })
  expect(invalid.status()).toBe(422)
  expect(Object.keys((await findErrors(invalid)) ?? {}).toSorted()).toEqual(['email', 'firstName', 'privacyAccepted'])
  const seats = await register(request, MAIN, TALK, { email: 'viele@test.example', seats: '9' })
  expect([409, 422]).toContain(seats.status())
})

test('English registration on the second site gets an English mail', async ({ request }) => {
  await register(request, POOLS, '/en/courses/front-crawl-adults', { email: 'emma@test.example' })
  const mail = await mailTo(request, 'emma@test.example', /./)
  expect(mail.subject).toContain('Front crawl')
  expect(mail.text).toContain('https://falkensund-baeder.localhost/en/course-registration#')
})

test('calendar file', async ({ request }) => {
  const response = await request.get(`${MAIN}${TOUR}/kalender`)
  expect(response.headers()['content-type']).toContain('text/calendar')
  expect(await response.text()).toContain('BEGIN:VEVENT')
})

async function findErrors(response: any): Promise<Record<string, unknown> | undefined> {
  const body = await response.json()
  return body.errors ?? elements(body, 'fsevents_calendar')[0]?.content.data.errors
}
