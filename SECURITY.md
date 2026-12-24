# Security Policy

## Reporting a vulnerability

MicuPanel is a private, self-hosted admin panel. If you discover a security
issue, please report it privately to the maintainer rather than opening a
public issue.

## What the application does

- **Sign-in**: no public registration, limits per account and per address,
  optional two-factor authentication with single-use codes. Security settings
  and API tokens ask for the password again. Changing the password signs out
  every other device.
- **API**: Sanctum tokens with `read` or `write` access and an expiry date,
  limited to 60 requests per minute.
- **Browser**: a Content-Security-Policy without `unsafe-inline`, `unsafe-eval`
  or third-party origins. Everything the pages load is self-hosted.
- **Requests**: only listed proxies may set forwarded headers, and production
  answers only for the host in `APP_URL`.
- **Input**: every write is validated. Links must be http or https, and
  repository addresses with embedded credentials are rejected.
- **Monitoring**: hosts are resolved first and the request is pinned to that
  address. Loopback, private and reserved ranges are refused.
- **Status page**: shows the name, link and uptime of published projects only.
- **Exports**: CSV cells that a spreadsheet would run as a formula are escaped.
- **Dependencies**: audited in CI on every push and once a week.

Every signed-in account can see and change everything. Only create accounts for
people you trust with the whole panel.

## Running it safely

- Do not store passwords, keys or tokens in projects or notes.
- Run `composer install` after each update. `composer audit` without `--locked`
  checks what is really installed.
- Keep the database, `.env` and cached configuration unreadable for other
  accounts on the server. See [docs/deployment.md](docs/deployment.md).
