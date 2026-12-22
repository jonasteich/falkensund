import type { H3Event } from 'h3'

/** Forms of other websites must not post with the cookies of our visitors (in addition to SameSite=Lax). */
export function assertSameOrigin(event: H3Event): void {
  const site = getRequestHeader(event, 'sec-fetch-site')
  if (site && site !== 'same-origin') throw createError({ statusCode: 403, statusMessage: 'Forbidden' })
  const origin = getRequestHeader(event, 'origin')
  if (origin && URL.parse(origin)?.host !== getRequestHeader(event, 'host')) {
    throw createError({ statusCode: 403, statusMessage: 'Forbidden' })
  }
}
