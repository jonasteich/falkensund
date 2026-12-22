# TYPO3 findings

Behaviour of TYPO3 14.3.14 and extensions that surprised us. Everything was verified in the source code or by a test, not taken from memory.

## Wrong without any error message

- `QueryBuilder::forUpdate()` loses the lock in the TYPO3 wrapper. Write the SQL out (`RegistrationRepository`).
- `extension:setup` swallows schema errors, and a stale TCA cache leads to missing columns. Always run `cache:flush` first.
- `#[WebhookMessage]` only works if the class is a **service**. Excluded in `Services.yaml`, the webhook is never sent.
- Extbase `equals('uid', …)` with a strict language finds nothing in translations. Use `setRespectSysLanguage(false)`.
- `AbstractValueObject::getValue()` shadows a property `$value`, so `NumberRange` always fails. Use another name.
- EXT:solr indexes page types 1 and 7 only and requires `config.index_enable = 1`.
- HMENU skips folders. EXT:felogin and EXT:headless both use template key 10.
- `group` with `manyToOne` creates a LONGTEXT column. Declare `int` in `ext_tables.sql` to get usable joins.

## Unexpected

- Unknown query parameters without `cHash` lead to 404, which includes `utm_*`. The frontend only forwards parameters TYPO3 knows (`cmsPath`).
- Pages for guests carry `max-age`. After a login the browser showed the old navigation, so the proxy overrides `Cache-Control`.
- Without routing, webhook messages are handled **synchronously**. A broken webhook record then aborts saving in the backend.
- The Messenger route `*` is only a fallback since version 14 (Important #101699).
- `l10n_mode=exclude` values are copied into translations with the permissions of the person saving. Editors of originals therefore need all languages.
- With `publish_access=1`, even the owner of a workspace has to set the stage "ready to publish" first.
- `RateLimit` only applies to uncached actions, `Authorize` answers 403.
- `DataHandler::start()` resets the correlation id. The slug hook of EXT:redirects needs its own on the command line.

## EXT:headless 5.0.0

- Setting a new password ends in an exception, because the field `hash` lacks the namespace `tx_felogin_login`. We ship a corrected template.
- Links to another site and entries of the sitemap index keep the API host. Solved by the listener `PublicLinks`.
- EXT:form reports `success` after **every** step. The form is only finished after the last one.
