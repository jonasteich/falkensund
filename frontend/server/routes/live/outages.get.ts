/** Tells open pages that something changed. The data itself comes from the API, in the language of the page. */
export default defineEventHandler(async (event) => {
  const stream = createEventStream(event)
  setResponseHeader(event, 'x-accel-buffering', 'no')
  const unsubscribe = outageEvents.subscribe((payload) => void stream.push({ event: 'outage', data: payload }))
  const heartbeat = setInterval(() => void stream.push({ event: 'ping', data: '' }), 25_000)
  stream.onClosed(async () => {
    clearInterval(heartbeat)
    unsubscribe()
    await stream.close()
  })
  return stream.send()
})
