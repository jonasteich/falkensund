import { expect, test, type APIRequestContext } from '@playwright/test'
import { MAIN, POOLS, accounts, clearMails, elements, json, login, mailTo, reactionSecret, sql, token, typo3 } from '../../lib/cms.ts'

test.describe('newsletter', () => {
  const subscribe = (request: APIRequestContext, email: string, base = MAIN, topics = ['magazine']) =>
    request.post(`${base}/_api/v1/newsletter`, { data: { email, topics, privacyAccepted: true } })

  test.beforeEach(async ({ request }) => {
    sql('delete from tx_fsservice_subscription')
    typo3('cache:flush')
    await clearMails(request)
  })

  test('double opt-in, repeated confirm, unsubscribe', async ({ request }) => {
    expect((await subscribe(request, 'neu@test.example')).status()).toBe(202)
    const link = token((await mailTo(request, 'neu@test.example', /./)).text)
    const api = `${MAIN}/_api/v1/newsletter/${link}`
    expect((await json(request, api)).status).toBe('pending')
    for (let i = 0; i < 2; i++) expect((await (await request.post(`${api}/confirm`, { data: {} })).json()).status).toBe('active')
    expect((await (await request.post(`${api}/unsubscribe`, { data: {} })).json()).status).not.toBe('active')
  })

  test('subscribing twice at the same time creates one record', async ({ request }) => {
    const answers = await Promise.all([1, 2, 3].map(() => subscribe(request, 'dreimal@test.example')))
    expect(answers.map((answer) => answer.status())).toEqual([202, 202, 202])
    expect(sql("select count(*) from tx_fsservice_subscription where email='dreimal@test.example'")[0]![0]).toBe('1')
  })

  test('answer for a known address is the same as for a new one', async ({ request }) => {
    const first = await subscribe(request, 'bekannt@test.example')
    const link = token((await mailTo(request, 'bekannt@test.example', /./)).text)
    await request.post(`${MAIN}/_api/v1/newsletter/${link}/confirm`, { data: {} })
    const second = await subscribe(request, 'bekannt@test.example')
    expect([second.status(), await second.text()]).toEqual([first.status(), await first.text()])
  })

  test('rate limit, wrong input, other site', async ({ request }) => {
    expect((await subscribe(request, 'x@test.example', POOLS)).status()).toBe(404)
    expect((await request.post(`${MAIN}/_api/v1/newsletter`, { form: { email: 'a@b.example' } })).status()).toBe(415)
    expect((await (await subscribe(request, 'nichts', MAIN, ['hacks'])).json()).errors).toMatchObject({ email: ['invalid'], topics: ['choose-one'] })
    let last = 0
    for (let i = 0; i < 6; i++) last = (await subscribe(request, `flut${i}@test.example`)).status()
    expect(last).toBe(429)
  })
})

test.describe('customer portal', () => {
  test.beforeEach(() => {
    typo3('cache:flush')
  })

  const portal = async (request: APIRequestContext) => elements(await json(request, `${MAIN}/mein-konto`), 'fsservice_portal')[0].content.data

  test('wrong password and ended account stay outside', async ({ request }) => {
    await login(request, { ...accounts.frontend['1']!, password: 'falsch' })
    await json(request, `${MAIN}/mein-konto`, 403)
    await login(request, accounts.frontend['3']!)
    await json(request, `${MAIN}/mein-konto`, 403)
  })

  test('only own meters, foreign meter is refused', async ({ request, playwright }) => {
    await login(request, accounts.frontend['1']!)
    const own = await portal(request)
    expect(own.customer).toBe('Tomma Brandt')
    expect(own.meters.map((meter: any) => meter.number)).toEqual(expect.arrayContaining(['1EMH0012345678', '6WZG0098765432']))
    expect(own.meters).toHaveLength(2)

    const other = await playwright.request.newContext({ ignoreHTTPSErrors: true })
    await login(other, accounts.frontend['2']!)
    const foreign = (await portal(other)).meters[0]
    expect(foreign.number).toBe('1EMH0055555555')
    const attack = await submit(request, foreign, '9999', today())
    expect(attack.status()).toBe(403)
  })

  test('readings: plausibility, duplicate day, two clicks at once', async ({ request }) => {
    sql('delete from tx_fsservice_reading where meter=1 and uid>=1000')
    await login(request, accounts.frontend['1']!)
    const meter = (await portal(request)).meters.find((item: any) => item.number === '1EMH0012345678')
    expect((await submit(request, meter, '100', today())).status()).toBe(422)
    expect((await submit(request, meter, '21000', day(3))).status()).toBe(422)
    const twice = await Promise.all([submit(request, meter, '20900', today()), submit(request, meter, '20900', today())])
    expect(twice.map((answer) => answer.status()).toSorted()).toEqual([201, 422])
    expect((await portal(request)).meters.find((item: any) => item.id === meter.id).readings[0]).toMatchObject({ value: 20900 })
  })

  const day = (offset: number) => new Date(Date.now() + offset * 86_400_000).toLocaleDateString('sv-SE')
  const today = () => day(0)
  const submit = (request: APIRequestContext, meter: any, value: string, readOn: string) =>
    request.post(MAIN + meter.form.action, {
      form: { ...meter.form.hidden, [`${meter.form.fieldPrefix}[amount]`]: value, [`${meter.form.fieldPrefix}[readOn]`]: readOn },
      maxRedirects: 0,
    })
})

test.describe('control room (reaction)', () => {
  const report = (request: APIRequestContext, data: object, secret = reactionSecret) =>
    request.post(`${MAIN}/typo3/reaction/6d1f3f0e-5a52-4bb4-9f0a-0a6fd1f0c001`, { data, headers: { 'x-api-key': secret } })
  const outage = { id: 'LS-1', title: 'Rohrbruch Seilergasse', commodity: 'water', state: 'reported', startsAt: new Date().toISOString(), districts: ['Altstadt'], message: 'Trupp ist unterwegs.' }

  test('wrong secret', async ({ request }) => {
    expect((await report(request, outage, 'falsch')).status()).toBe(401)
  })

  test('same report four times at once creates one outage, later reports update it', async ({ request }) => {
    const answers = await Promise.all([1, 2, 3, 4].map(() => report(request, outage)))
    expect(answers.map((answer) => answer.status()).toSorted()).toEqual([200, 200, 200, 201])
    expect(sql("select count(*) from tx_fsservice_outage where external_id='LS-1' and deleted=0")[0]![0]).toBe('1')
    expect((await report(request, { ...outage, state: 'resolved', message: 'Fertig.' })).status()).toBe(200)
    const outages = await json(request, `${MAIN}/_api/v1/outages`)
    expect(outages.current.map((item: any) => item.title)).not.toContain('Rohrbruch Seilergasse')
    expect(outages.resolved.map((item: any) => item.title)).toContain('Rohrbruch Seilergasse')
  })

  test('invalid payload', async ({ request }) => {
    expect((await report(request, { ...outage, commodity: 'lava' })).status()).toBe(400)
  })
})

