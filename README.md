# MicuPanel

[![CI](https://github.com/Alexandru2984/micuPanel/actions/workflows/ci.yml/badge.svg)](https://github.com/Alexandru2984/micuPanel/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.4%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

A self-hosted panel that keeps track of the projects, domains, services and
uptime on your server.

![The dashboard with sample data](public/images/dashboard.webp)

## Features

- **Projects** with their domains, repositories, services, notes, links, tags,
  paths and ports on one page. Filters, favorites and a command palette
  (<kbd>Ctrl</kbd> <kbd>K</kbd>).
- **Monitoring** every five minutes: response times, 90 days of uptime,
  incidents, certificate expiry and an optional webhook.
- **Public status page** for the projects you choose to publish.
- **Notes and to-dos** collected across all projects.
- **Activity log** of changes, with old and new values, and of sign-ins.
- **Account security**: two-factor authentication, recovery codes, a list of
  signed-in devices, expiring API tokens. There is no public sign-up.
- **Import and export** as JSON, plus CSV for spreadsheets.
- **Discovery**: scan a folder and add the projects found there.
- **REST API** with read-only and read-write tokens.
- Light and dark themes, installable on a phone, usable by keyboard.

MicuPanel records information about a server. It never runs commands on it.

## Tech stack

Laravel 13, PHP 8.4+, SQLite (or any database Laravel supports), Tailwind CSS 4,
Alpine.js and Vite.

## Getting started

```bash
git clone https://github.com/Alexandru2984/micuPanel.git
cd micuPanel

composer setup

# Create your login (there is no sign-up). Asks for a password.
php artisan micupanel:user you@example.com --name="Your Name"

php artisan serve
```

For sample data in development, run `php artisan db:seed` and sign in as
`admin@micupanel.test` with the password `password`. The seeder refuses to run
in production.

Locked out? `php artisan micupanel:user you@example.com` sets a new password and
`--reset-2fa` turns two-factor authentication off.

## Auto-discovery

Import projects found under a directory:

```bash
php artisan micupanel:discover --dir=/home/you
```

## API

All API endpoints require a Sanctum personal access token and are rate
limited to **60 requests/minute per user**.

Create a token under Settings, API tokens, or on the command line:

```bash
php artisan micupanel:token you@example.com --name=ci --days=90
php artisan micupanel:token you@example.com --name=backup --read-only
```

Call the API:

```bash
curl -H "Authorization: Bearer <token>" \
     -H "Accept: application/json" \
     https://your-host/api/projects
```

| Method | Endpoint | Description |
| ------ | -------- | ----------- |
| `GET` | `/health` | Public liveness probe |
| `GET` | `/api/user` | Current authenticated user |
| `GET` | `/api/projects` | List projects. Filters: `q`, `status`, `environment`, `tag` |
| `POST` | `/api/projects` | Create a project (validated) |
| `GET` | `/api/projects/{id}` | Show a project with relations |
| `PUT/PATCH` | `/api/projects/{id}` | Update a project (validated) |
| `DELETE` | `/api/projects/{id}` | Delete a project |
| `POST` | `/api/projects/{id}/deployed` | Record a deployment |
| `GET` | `/api/stats` | Aggregate counts |
| `GET` | `/api/tags` · `/api/domains` · `/api/services` | Catalog listings |
| `GET` | `/api/export/projects.json` | Full JSON export |
| `GET` | `/api/export/projects.csv` | CSV export (formula-injection safe) |

## Testing & code quality

```bash
composer test          # PHPUnit (clears config cache first)
vendor/bin/pint        # format code (Laravel Pint)
vendor/bin/pint --test # check formatting without writing
composer audit         # dependency vulnerability scan
```

The tests only run against an in-memory database and refuse to start otherwise.
CI runs them on PHP 8.4 and 8.5, together with code style, dependency audits and
a front-end build.

## Deployment

See [docs/deployment.md](docs/deployment.md) for updates, the scheduler, Nginx,
file permissions and settings. Security is described in
[SECURITY.md](SECURITY.md).

## License

MIT — see [LICENSE](LICENSE).
