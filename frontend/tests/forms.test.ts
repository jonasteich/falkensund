import { describe, expect, it } from 'vitest'
import { hiddenLoginValues, isEnabled, loginFieldName, type FormElement } from '../shared/forms'

const element = (condition: string): FormElement => ({
  type: 'Text', identifier: 'meter', label: '', name: '', value: '', defaultValue: '', properties: [],
  renderingOptions: { enabled: false }, variants: [{ identifier: 'v', condition, renderingOptions: { enabled: true } }],
})
describe('isEnabled', () => {
  it('follows the value', () => {
    const field = element('traverse(formValues, "topic") == "meter"')
    expect(isEnabled(field, { topic: 'meter' })).toBe(true)
    expect(isEnabled(field, { topic: 'other' })).toBe(false)
    expect(isEnabled(field, {})).toBe(false)
  })
  it('understands !=', () => expect(isEnabled(element("traverse(formValues, 'topic') != 'meter'"), { topic: 'x' })).toBe(true))
  it('leaves other conditions to the server', () => expect(isEnabled(element('stepIdentifier == "b"'), {})).toBe(false))
})
it('builds the names TYPO3 expects', () => {
  expect(loginFieldName({ type: 'hidden', name: 'hash', namespace: 'tx_felogin_login' })).toBe('tx_felogin_login[hash]')
  expect(hiddenLoginValues([{ type: 'hidden', name: 'a', value: false }, { type: 'hidden', name: 'b', value: 3 }, { type: 'text', name: 'c' }])).toEqual({ a: '', b: '3' })
})
