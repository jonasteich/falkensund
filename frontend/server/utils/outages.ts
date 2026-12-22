import { createHmac, timingSafeEqual } from 'node:crypto'

type Listener = (payload: string) => void
const listeners = new Set<Listener>()

/** In-process fan-out. With several Node instances the webhook has to reach each of them, or a broker takes over. */
export const outageEvents = {
  subscribe(listener: Listener): () => void {
    listeners.add(listener)
    return () => listeners.delete(listener)
  },
  publish(payload: string): number {
    for (const listener of listeners) listener(payload)
    return listeners.size
  },
}

/** Same calculation as TYPO3\CMS\Webhooks\MessageHandler\WebhookMessageHandler::buildHash() */
export function isSignedByTypo3(body: string, signature: string, identifier: string, secret: string): boolean {
  if (secret === '' || identifier === '') return false
  const expected = createHmac('sha256', secret).update(`${identifier}:${body}`).digest()
  const given = Buffer.from(signature, 'hex')
  return given.length === expected.length && timingSafeEqual(given, expected)
}
