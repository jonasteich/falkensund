# Decisions

1. **Own thin Nuxt layer instead of `@t3headless/nuxt-typo3`.** We need the proxy, our own contract and two sites in one instance. The price: keeping up with EXT:headless is our job.
2. **The browser never talks to TYPO3 directly.** Nitro forwards to configured hosts only. Cookies stay same-origin, no CORS, and `/typo3` is not reachable through the website.
3. **No page cache in the frontend.** TYPO3 caches with tags and expiry dates. A second cache would have to rebuild all of that. Proxy answers are `private, no-cache`.
4. **JSON from the TCA schema.** One serializer for all records, special cases are normalizers. New fields need no TypoScript.
5. **Two ways to the data.** What belongs to a page (events, portal) is an Extbase plugin answering JSON. What is stateless (outages, tariffs, search, newsletter) is an API route. Routes belong to a site set.
6. **Bookings use DBAL and a row lock.** Capacity is only correct if all bookings of one event run one after the other. Extbase cannot lock.
7. **Links in mails are derived HMACs in the URL fragment.** Nothing usable is stored in the database or written to server logs. GET never changes anything, because mail scanners open links.
8. **Mails and webhooks go through a queue.** A dead receiver must not break a booking or saving in the backend.
9. **Live outages:** TYPO3 webhook, signed Nitro endpoint, Server-Sent Events. Distribution happens inside the process, which suits a single Node instance.
10. **Outages are not versioned.** The control room has to publish immediately. Approval only applies to editorial content.
11. **Money is an integer** and rounded once at the end.
12. **Demo content goes through the DataHandler.** Permissions, slugs, translations and hooks run as in daily work, and the fixtures test the schema along the way.
13. **No secrets in the repository.** `ddev setup` generates them per computer in `.ddev/.env.web`.
