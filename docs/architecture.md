# Architecture

```mermaid
flowchart LR
  B[Browser] -->|HTML, /_cms, /live| N[Nuxt / Nitro]
  B -->|images, files| W[nginx]
  N -->|JSON, server side| T[TYPO3]
  T --> D[(MariaDB)]
  T --> S[(Solr)]
  T -->|queue| M[Messenger worker]
  M -->|mails| P[Mail server]
  M -->|signed webhook| N
```

The browser only talks to the website host. Nitro forwards requests to the TYPO3 host configured for that website and passes cookies through, so login, forms and previews work without CORS.

## Directories

| Path | Content |
|---|---|
| `cms/packages/` | TYPO3 extensions of the project |
| `cms/config/` | site configuration and system settings |
| `frontend/` | Nuxt application: `app/` components, `server/` proxy, webhook and live channel, `shared/` logic without framework |
| `e2e/` | Playwright: `tests/api` JSON contract and states, `tests/ui` accessibility, journeys, backend |
| `.ddev/` | local environment |

## Extensions

Dependencies only point upwards in this table.

| Extension | Responsibility |
|---|---|
| `fs_core` | record serializer (TCA schema to JSON), API routing with `#[ApiRoute]`, problem responses, cache lifetime |
| `fs_sitepackage` | site sets, backend layouts, page types, Content Blocks, containers, forms |
| `fs_magazine` | articles, topics, RSS feed |
| `fs_events` | events, registration, calendar files, backend module |
| `fs_service` | outages, tariffs, newsletter, meter readings, reaction, webhook, dashboard widget |
| `fs_search` | search and suggestions on Solr |
| `fs_sites` | combines the site sets of both websites; the only one that knows all others |
| `fs_demo` | demo content, users and permissions; development only |

## Sites

| Site | Languages | Missing translation |
|---|---|---|
| `falkensund` | German, English, Easy German | English: page is not available. Easy German: falls back to German |
| `baeder` | German, English | English: page is not available |

A site only has the features of its site set. The pools have no outage API, for example.

## From a record to the screen

1. An editor saves a content element. TYPO3 flushes the cache tags of the page.
2. `RecordSerializer` turns the record into JSON through the Record API and the TCA schema.
3. EXT:headless wraps it into the page document. TYPO3 caches the result until the next start or end time of any record in it.
4. Nuxt fetches the document and picks a component from `frontend/app/components/elements/registry.ts`.

## Roles

| Group | May | Publishes |
|---|---|---|
| Redaktion Stadtwerke | pages and content of the utility | no, workspace only |
| Redaktion Bäder | the pools, including registrations | yes |
| Störungsdienst | outages | yes, immediately |
| Übersetzung | translations | no, workspace only |
| Chefredaktion | both sites, redirects, link checker | yes, reviews the workspace |

## States covered by tests

Expired, duplicate, concurrent, second site, other language, workspace and restricted editor. Each feature is tested against those that apply, for example two people booking the last seat at the same time.
