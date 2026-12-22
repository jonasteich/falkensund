/** Receiver of the TYPO3 webhook "falkensund/outage-changed". */
export default defineEventHandler(async (event) => {
  const { outageWebhookId, outageWebhookSecret } = useRuntimeConfig(event)
  const body = (await readRawBody(event)) ?? ''
  if (!isSignedByTypo3(body, getRequestHeader(event, 'webhook-signature') ?? '', String(outageWebhookId), String(outageWebhookSecret))) {
    throw createError({ statusCode: 401, statusMessage: 'Unauthorized' })
  }
  outageEvents.publish('changed')
  setResponseStatus(event, 202)
  return { accepted: true }
})
