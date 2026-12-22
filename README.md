# Stadtwerke Falkensund

A headless TYPO3 reference project: TYPO3 14.3 LTS delivers content and business logic as JSON, a Nuxt 4 application renders the website.

The municipal utility "Stadtwerke Falkensund" is fictional, and so are all people, figures and addresses. The demo content is German, with English and Easy German ("Leichte Sprache") translations.

> The whole project was built by an AI (Claude) to find out how well it copes with TYPO3. Treat it as a reference and playground, not as a product.

## What is inside

- **Two websites in one TYPO3**: the utility (German, English, Easy German) and its public pools (German, English), with separate editors, domains and site settings
- **Page types**: standard pages, articles, campaign pages with a running time
- **20 custom content elements** built with Content Blocks, plus nested containers
- **Events** with registration, limited seats, waiting list, double opt-in, calendar file and a backend module with CSV export
- **Outages**, published by the control room without approval and pushed to open pages in real time
- **Customer portal** with login, password recovery and meter readings
- **Tariff calculator, newsletter, multi-step contact form, Solr search with suggestions, RSS, sitemaps, redirects**
- **Editorial workflow**: five user groups, a workspace with approval, preview links for people without an account
- **Integrations**: incoming reaction, outgoing signed webhook, message queue, scheduler tasks, dashboard widget

## Local setup

The setup is tested on macOS from a fresh clone. The Windows steps follow the DDEV documentation and have not been tried on a Windows computer yet.

Everything runs in Docker through [DDEV](https://ddev.com). You do **not** need PHP, Composer, Node or a database on your computer.

| Needed | Notes |
|---|---|
| [Git](https://git-scm.com) | |
| A Docker provider | see your system below |
| [DDEV](https://docs.ddev.com/en/stable/users/install/ddev-installation/) 1.25 or newer | |
| Free memory | about 4 GB for Docker |
| Free ports | 80 and 443 |

### macOS

1. Install [Homebrew](https://brew.sh) if you do not have it.
2. Install a Docker provider and start it once, for example [OrbStack](https://orbstack.dev) or [Docker Desktop](https://www.docker.com/products/docker-desktop/).
3. Install DDEV and trust its local certificates:

   ```bash
   brew install ddev/ddev/ddev
   mkcert -install
   ```

4. Continue with [All systems](#all-systems).

### Windows

Use WSL2. Files then live in the Linux file system, which is much faster than a folder on `C:`.

1. Open PowerShell **as administrator**, install WSL2 with Ubuntu and restart the computer:

   ```powershell
   wsl --install
   ```

2. Install DDEV with the Windows installer from the [DDEV releases](https://github.com/ddev/ddev/releases) and choose the WSL2 option. It can set up Docker inside WSL2 and the certificates for your Windows browser as well. The [DDEV documentation](https://docs.ddev.com/en/stable/users/install/ddev-installation/) describes the options.
3. Open the **Ubuntu** terminal. Run all further commands there, not in PowerShell.
4. Clone into your Linux home directory (`~`), not below `/mnt/c`.
5. Continue with [All systems](#all-systems).

### Linux

Install Docker and DDEV as described in the [DDEV documentation](https://docs.ddev.com/en/stable/users/install/ddev-installation/), then continue.

### All systems

```bash
git clone https://github.com/jonasteich/falkensund.git
cd falkensund
ddev setup
```

The first run downloads images and packages and takes several minutes. `ddev setup` creates random local secrets, installs the PHP and Node packages, creates the database and the search index, loads the demo content and builds the website. It can be run again at any time, but it **resets all content** to the demo state.

### Open it

| | Website | TYPO3 backend |
|---|---|---|
| Utility | <https://falkensund.localhost> | <https://falkensund-cms.localhost/typo3/> |
| Pools | <https://falkensund-baeder.localhost> | <https://falkensund-baeder-cms.localhost/typo3/> |

All mails end up in Mailpit: <https://falkensund.localhost:8026>.

All demo accounts share one password, generated for your computer. Show it with:

```bash
ddev demo-password
```

| Backend user | Role |
|---|---|
| `admin` | administrator |
| `redaktion` | editor of the utility, works in the workspace, cannot publish |
| `chefredaktion` | chief editor, reviews and publishes |
| `stoerungsdienst` | control room, outages only |
| `baeder` | editor of the pools, publishes directly |
| `uebersetzung` | translator, English and Easy German only |

The customer portal at `/anmelden` knows `tomma@kundschaft.example` and `karl@kundschaft.example`.

## Daily work

| Command | Purpose |
|---|---|
| `ddev start` / `ddev stop` | start and stop the project |
| `ddev build-frontend` | rebuild the website after changes in `frontend/` |
| `ddev typo3 <command>` | TYPO3 command line |
| `ddev database` | create or update the database schema |
| `ddev seed` | reset the content to the demo state |
| `ddev check` | code style, static analysis, unit and functional tests of both parts |
| `ddev launch` | open the website |

The end-to-end tests drive a real Chrome and need Node 22.12 or newer on your computer (on Windows: inside WSL2, together with Chrome for Linux). They reset the demo content first.

```bash
cd e2e
npm ci
npm test
```

## Documentation

- [Architecture](docs/architecture.md): parts, request flow, extensions, editorial roles
- [Development guide](docs/development.md): new content elements, API routes, tests, troubleshooting
- [Decisions](docs/decisions.md): why it is built this way
- [TYPO3 findings](docs/typo3-findings.md): surprising behaviour of TYPO3 14 and extensions, verified in the source code
- [Deployment notes](docs/deployment.md): what is missing before real use

## License

GPL-2.0-or-later, like TYPO3. See [LICENSE](LICENSE).
