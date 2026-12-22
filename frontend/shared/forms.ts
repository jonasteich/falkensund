/** Shared logic for forms described by TYPO3 (EXT:form, EXT:felogin). */
export interface LoginField { type: string, name?: string, namespace?: string, value?: unknown }
export interface FormElement {
  type: string, identifier: string, label: string, name: string, value: unknown, defaultValue: unknown
  properties: { options?: Record<string, string>, prependOptionLabel?: string, elementDescription?: string, fluidAdditionalAttributes?: Record<string, string>, text?: string } | []
  validators?: { identifier: string, options?: Record<string, number> }[]
  renderingOptions?: { enabled?: boolean }
  variants?: { identifier: string, condition: string, renderingOptions?: { enabled?: boolean } }[]
}

/** EXT:headless names some fields in full and leaves the prefix of others to the client. */
export function loginFieldName(field: LoginField): string {
  return field.namespace ? `${field.namespace}[${field.name}]` : field.name ?? ''
}

/** Values TYPO3 wants back unchanged: tokens, state, page number. */
export function hiddenLoginValues(fields: LoginField[]): Record<string, string> {
  return Object.fromEntries(
    fields.filter((field) => field.type === 'hidden' && field.name).map((field) => [loginFieldName(field), field.value === false || field.value == null ? '' : String(field.value)]),
  )
}

/**
 * Variants of EXT:form are evaluated by the server when a step is sent. Within a step the form has to follow at once,
 * so the comparison editors use most is understood here too. Any other condition is left to the server.
 */
export function isEnabled(element: FormElement, values: Record<string, unknown>): boolean {
  let enabled = element.renderingOptions?.enabled !== false
  for (const variant of element.variants ?? []) {
    const match = /^\s*traverse\(formValues,\s*(["'])([\w-]+)\1\)\s*(==|!=)\s*(["'])(.*?)\4\s*$/.exec(variant.condition)
    if (!match || variant.renderingOptions?.enabled === undefined) continue
    const isEqual = String(values[match[2]!] ?? '') === match[5]
    if (isEqual === (match[3] === '==')) enabled = variant.renderingOptions.enabled
  }
  return enabled
}
