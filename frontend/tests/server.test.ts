import { createHmac } from 'node:crypto'
import { describe, expect, it } from 'vitest'
import { isAllowedPath, parseOrigins } from '../server/utils/cms'
import { isSignedByTypo3 } from '../server/utils/outages'

describe('isAllowedPath', () => {
  it.each(['/', '/en/energy', '/_api/v1/outages?commodity=gas', '/typo3-news', '/a?b=../c'])('allows %s', (path) => expect(isAllowedPath(path)).toBe(true))
  it.each(['', 'a', '//evil.example', '/typo3', '/typo3/', '/TYPO3/login', '/%74ypo3/', '/a/../typo3', '/a/%2e%2e/typo3', '/\\evil', '/a%00', '/%', '/%2F/evil.example'])(
    'refuses %s', (path) => expect(isAllowedPath(path)).toBe(false))
})

describe('parseOrigins', () => {
  it('reads several websites', () =>
    expect(parseOrigins(' A.example=https://cms.a.example/ignored  b.example=http://b:8080 ')).toEqual({ 'a.example': 'https://cms.a.example', 'b.example': 'http://b:8080' }))
  it('fails at the start, not at the first visitor', () => expect(() => parseOrigins('a.example')).toThrow())
})

describe('isSignedByTypo3', () => {
  const sign = (body: string, id = 'id', secret = 'secret') => createHmac('sha256', secret).update(`${id}:${body}`).digest('hex')
  it('accepts the signature of TYPO3', () => expect(isSignedByTypo3('{}', sign('{}'), 'id', 'secret')).toBe(true))
  it('refuses everything else', () => {
    expect(isSignedByTypo3('{"a":1}', sign('{}'), 'id', 'secret')).toBe(false)
    expect(isSignedByTypo3('{}', sign('{}', 'other'), 'id', 'secret')).toBe(false)
    expect(isSignedByTypo3('{}', '', 'id', 'secret')).toBe(false)
    expect(isSignedByTypo3('{}', 'zz', 'id', 'secret')).toBe(false)
  })
  it('is closed without a secret', () => expect(isSignedByTypo3('{}', sign('{}', 'id', ''), 'id', '')).toBe(false))
})
