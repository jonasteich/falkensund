/** Documents TYPO3 answers itself: sitemaps, feeds, robots.txt and the JSON API below each language. */
const DOCUMENTS = /^\/(?:[a-z-]+\/)*(?:sitemap\.xml|feed\.xml|robots\.txt)$/
const API = /^\/(?:[a-z-]+\/)?_api\//

export default defineEventHandler(async (event) => {
  const { pathname } = getRequestURL(event)
  const isApi = API.test(pathname)
  if (!isApi && !DOCUMENTS.test(pathname)) return
  if (isApi && event.method === 'POST') assertSameOrigin(event)
  const body = event.method === 'POST' ? await readRawBody(event, false) : undefined
  return sendCmsResponse(event, await requestCms(event, event.path, { method: event.method, body }))
})
