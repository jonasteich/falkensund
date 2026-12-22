import { randomBytes } from 'node:crypto'

/** Content Security Policy with a nonce per answer. YouTube frames appear only after a click (ElVideo.vue). */
export default defineNitroPlugin((nitro) => {
  nitro.hooks.hook('render:html', (html, { event }) => {
    const nonce = randomBytes(16).toString('base64')
    const withNonce = (parts: string[]) => parts.map((part) => part.replace(/<script(?=[\s>])/g, `<script nonce="${nonce}"`))
    html.head = withNonce(html.head)
    html.bodyPrepend = withNonce(html.bodyPrepend)
    html.bodyAppend = withNonce(html.bodyAppend)
    setResponseHeaders(event, {
      'content-security-policy': [
        "default-src 'self'",
        `script-src 'nonce-${nonce}' 'strict-dynamic'${import.meta.dev ? " 'unsafe-eval'" : ''}`,
        "style-src 'self' 'unsafe-inline'",
        "img-src 'self' data:",
        "frame-src https://www.youtube-nocookie.com https://player.vimeo.com",
        // Workspace preview: the TYPO3 backend shows the website in a frame.
        `frame-ancestors 'self' ${URL.parse(cmsOrigin(event))?.origin.replace(/^http:/, 'https:') ?? ''}`,
        "form-action 'self'",
        "base-uri 'none'",
        "object-src 'none'",
      ].join('; '),
      'x-content-type-options': 'nosniff',
      'referrer-policy': 'strict-origin-when-cross-origin',
      'permissions-policy': 'camera=(), microphone=(), geolocation=()',
      // Pages differ by login and preview. TYPO3 caches, the browser asks.
      'cache-control': 'private, no-cache',
    })
  })
})
