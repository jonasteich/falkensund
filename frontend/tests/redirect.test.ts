import { describe, expect, it } from 'vitest'
import { cmsPath, localTarget, safePath } from '../shared/redirect'

describe('safePath', () => {
  it.each(['/', '/mein-konto', '/a?b=1#c', '/ä/ö'])('keeps %s', (path) => expect(safePath(path)).toBe(path))
  it.each(['//evil.example', '/\\evil.example', 'https://evil.example', 'javascript:alert(1)', '', '/a\nb', '/\t/evil.example', undefined, ['/a']])(
    'refuses %j', (value) => expect(safePath(value, '/start')).toBe('/start'))
})

describe('localTarget', () => {
  const own = ['www.example.org', 'cms.example.org']
  it('turns own hosts into paths', () => expect(localTarget('https://cms.example.org/a?b=1#c', own)).toBe('/a?b=1#c'))
  it('keeps relative targets', () => expect(localTarget('/a', own)).toBe('/a'))
  it('keeps other websites', () => expect(localTarget('https://other.example/a', own)).toBe('https://other.example/a'))
  it('refuses scripts', () => expect(localTarget('javascript:alert(1)', own)).toBe('/'))
  it('refuses a second host behind the own one', () => expect(localTarget('https://www.example.org//evil.example', own)).toBe('/'))
})

describe('cmsPath', () => {
  it('drops what TYPO3 does not know', () => expect(cmsPath('/a?utm_source=x&return=/b&q=1#c')).toBe('/a'))
  it('keeps plugin parameters and their hash', () =>
    expect(cmsPath('/a?tx_x%5Ba%5D=1&utm_source=x&cHash=2')).toBe('/a?tx_x%5Ba%5D=1&cHash=2'))
  it('keeps the preview of a workspace', () => expect(cmsPath('/a?ADMCMD_prev=abc')).toBe('/a?ADMCMD_prev=abc'))
  it('keeps a second question mark', () => expect(cmsPath('/a?tx_x=b?c')).toBe('/a?tx_x=b?c'))
})
