import { localTarget } from '#shared/redirect'

/**
 * Backend for frontend: /_cms?path=/service/kontakt answers with the JSON of that page.
 * The browser talks to its own origin only, so cookies of TYPO3 stay first-party and no CORS rule is needed.
 */
export default defineEventHandler(async (event) => {
  assertMethod(event, ['GET', 'HEAD', 'POST'])
  const path = getQuery(event).path
  if (typeof path !== 'string') throw createError({ statusCode: 400, statusMessage: 'Bad Request' })
  if (event.method === 'POST') assertSameOrigin(event)
  const body = event.method === 'POST' ? await readRawBody(event, false) : undefined
  const response = await requestCms(event, path, { method: event.method, body })
  const location = response.headers.get('location')
  if (location && response.status >= 300 && response.status < 400) {
    // A script cannot read the target of a 3xx answer, so it becomes data.
    for (const cookie of response.headers.getSetCookie()) appendResponseHeader(event, 'set-cookie', cookie)
    const host = (getRequestHeader(event, 'host') ?? '').replace(/:\d+$/, '')
    return { redirect: { url: localTarget(location, [host, new URL(cmsOrigin(event)).hostname]), status: response.status } }
  }
  const answer = await sendCmsResponse(event, response)
  // The JSON depends on the session. TYPO3 allows caches for guests, but after a login the browser would still show the old answer.
  setResponseHeader(event, 'cache-control', 'private, no-cache')
  setResponseHeader(event, 'vary', 'Cookie')
  return answer
})
