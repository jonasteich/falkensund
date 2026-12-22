# Development guide

## Add a content element

1. Create `cms/packages/fs_sitepackage/ContentBlocks/ContentElements/<name>/config.yaml`.
2. Flush caches first, then update the database. The other order can silently miss columns. `ddev database` does both.

   ```bash
   ddev database
   ```

3. The JSON follows from the schema, no TypoScript needed.
4. Add `El<Name>.vue` in `frontend/app/components/elements/` and register it in `registry.ts`.
5. Use the element in the demo content (`cms/packages/fs_demo/Resources/Private/Fixtures/`). Accessibility and console errors are then checked automatically.

## Add an API route

Add a public method with `#[ApiRoute]` to a service of an extension. It is reachable below `/<language>/_api/v1/` on sites that include the named site set. Throw `ApiProblem` for errors; the client gets `application/problem+json`.

## Work on the frontend with hot reload

```bash
ddev exec "supervisorctl stop webextradaemons:frontend"
ddev exec "cd frontend && npm run dev -- --host 0.0.0.0 --port 3000"
```

Restart the built version with `ddev build-frontend`.

## Checks

| Command | Covers |
|---|---|
| `ddev check` | PHP code style, PHPStan level 8, PHPUnit unit and functional tests, ESLint, TypeScript, Vitest |
| `cd e2e && npm run test:api` | JSON contract, permissions, states |
| `cd e2e && npm run test:ui` | accessibility, journeys, backend in Chrome |

Functional tests create their own databases. End-to-end tests reset the demo content; `SKIP_SEED=1` keeps it.

## Demo content

Fixtures are YAML files, written through the DataHandler. Dates such as `@+14 days 18:00` are relative, so running, planned and expired records keep their state on any day.

## Troubleshooting

| Problem | Solution |
|---|---|
| Ports 80 or 443 are in use | Stop the other program, or run `ddev config global --router-http-port=8080 --router-https-port=8443`. The site configuration expects the default ports, so freeing them is the better way. |
| Browser warns about the certificate | `mkcert -install`, restart the browser, `ddev restart`. On Windows the certificate must be known to Windows, see the DDEV documentation. |
| `*.localhost` is not found (Safari, some tools) | Use Chrome, Edge or Firefox, or add the four host names with `127.0.0.1` to the hosts file |
| Website answers 502 | It is not built yet or crashed: `ddev build-frontend`, then `ddev logs -s web` |
| Website answers 421 | The host is missing in `NUXT_CMS_ORIGINS` in `.ddev/config.yaml` |
| Mails or live outages do not arrive | The queue worker is not running: `ddev exec "supervisorctl status"` |
| Search finds nothing | `ddev solrctl apply`, then `ddev typo3 fs:search:index --rebuild` |
| Changes in PHP services have no effect | `ddev typo3 cache:flush` |
| `bash\r: No such file or directory` on Windows | The files were checked out with Windows line endings. Clone again inside WSL2. |
