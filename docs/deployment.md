# Deployment notes

The repository contains a local environment only. Before real use:

- **Secrets:** set `TYPO3_ENCRYPTION_KEY`, `NUXT_OUTAGE_WEBHOOK_SECRET` and the secrets of the reaction and webhook records. Never reuse local values.
- **System settings:** `cms/config/system/additional.php` only configures DDEV. Set database, mail transport, `trustedHostsPattern` and `reverseProxyIP`, and turn off `displayErrors`, `devIPmask` and `debug`, which are on in `settings.php`.
- **Hosts:** set the `FS_*` variables used in `cms/config/sites/` and `NUXT_CMS_ORIGINS` (`public-host=http://typo3-host`, separated by spaces).
- **Packages:** `composer install --no-dev`. This leaves out `fs_demo` and with it the demo accounts.
- **Workers:** keep `typo3 messenger:consume doctrine` running and call `typo3 scheduler:run` every minute. Without the worker no mail and no webhook leaves the system.
- **Reverse proxy:** nginx has to serve `/fileadmin`, `/_assets` and `/typo3temp/assets` on the website host and must overwrite `X-Forwarded-For`. Disable buffering for `/live/`.
- **Several Node instances:** the outage webhook has to reach each of them, or a broker distributes the events (see [decision 9](decisions.md)).
- **Backend:** restrict access to the TYPO3 host, for example to a VPN. Visitors never need it.
