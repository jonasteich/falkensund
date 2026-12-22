/** Own hosts become a path, so the router can navigate without a full page load. Other targets stay absolute. */
export function localTarget(location: string, ownHosts: string[]): string {
  const url = URL.parse(location, 'https://own.invalid')
  if (!url || !/^https?:$/.test(url.protocol)) return '/'
  if (url.hostname !== 'own.invalid' && !ownHosts.includes(url.hostname)) return url.href
  return safePath(url.pathname + url.search + url.hash)
}

/** For targets from the address bar (?return=…): only paths of this website, never "//host" or "/\host". */
export function safePath(value: unknown, fallback = '/'): string {
  if (typeof value !== 'string' || !/^\/(?![/\\])/.test(value) || /[\p{Cc}\\]/u.test(value)) return fallback
  return value
}

/**
 * Parameters TYPO3 knows. Everything else (campaign tracking, ?return=, ?q=) belongs to the website: TYPO3 would answer
 * an unknown parameter without cHash with 404 and store a separate copy of the page for each known one.
 */
export function cmsPath(fullPath: string): string {
  const [path = '/', query = ''] = fullPath.replace(/#.*$/s, '').split(/\?(.*)/s)
  const kept = query.split('&').filter((pair) => /^(tx_|ADMCMD_|cHash=|type=|logintype=)/.test(pair))
  return kept.length ? `${path}?${kept.join('&')}` : path
}
