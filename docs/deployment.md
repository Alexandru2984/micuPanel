# Deployment

MicuPanel runs behind Nginx and PHP-FPM. PHP 8.4 or newer is required.

## Update an existing installation

Git, Composer and npm run as the owner of the checkout. Artisan runs as the
PHP-FPM user (`www-data` here), because both write to the SQLite database, the
log and the caches:

```bash
cp database/database.sqlite "database/database.sqlite.bak-$(date +%Y%m%d-%H%M%S)"
sudo -u www-data php artisan down --render="errors::503"
git pull --ff-only
rm -f bootstrap/cache/config.php bootstrap/cache/routes-v7.php
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci && npm run build
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan optimize
sudo -u www-data php artisan up
```

`composer.lock` only describes the versions; security fixes reach the server
when `composer install` runs. Check what is installed with `composer audit`
(without `--locked`).

If the update has to be undone: `php artisan down`, check out the previous
commit, restore the database copy, run `composer install` and `npm run build`
again, then `php artisan optimize && php artisan up`.

## Settings

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_URL` | | Public address. In production, requests for any other host are refused |
| `TRUSTED_PROXIES` | `127.0.0.1,::1` | Addresses allowed to set `X-Forwarded-For` and `X-Forwarded-Proto`. Never use `*` |
| `MICUPANEL_ALERT_WEBHOOK` | | Called when a site goes down or recovers. The message is in both `content` and `text` |
| `MICUPANEL_MONITOR_ALLOW_PRIVATE` | `false` | Lets the monitor request loopback and private addresses |
| `MICUPANEL_DISCOVER_DIR` | parent folder | Folder scanned by `micupanel:discover` |
| `MICUPANEL_REPOSITORY_URL` | this repository | Source link on the public pages |

Run `php artisan config:cache` after changing `.env`.

## Scheduler

Monitoring and cleanup need one cron entry. Run it as the PHP-FPM user so the
SQLite and log files keep the right owner, for example in
`/etc/cron.d/micupanel`:

```cron
* * * * * www-data cd /srv/micupanel && php artisan schedule:run >/dev/null 2>&1
```

## File permissions

Sessions, password hashes and the application key must not be readable by other
accounts on the machine:

```bash
chmod 640 .env
chmod 660 database/database.sqlite*
chmod 2770 database storage storage/logs bootstrap/cache
```

PHP-FPM needs write access to `database/`, `storage/` and `bootstrap/cache/`.

## Nginx

The application sends its own security headers. Set headers in Nginx only for
static files, otherwise every page carries two policies.

```nginx
server {
    listen 443 ssl;
    listen [::]:443 ssl;
    server_name panel.example.com;
    root /srv/micupanel/public;
    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # File names contain a content hash.
    location /build/ {
        add_header Cache-Control "public, max-age=31536000, immutable";
        add_header X-Content-Type-Options "nosniff" always;
        try_files $uri =404;
    }

    location = /index.php {
        fastcgi_pass unix:/run/php/php-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ \.php$ {
        return 404;
    }

    location ~ /\.(?!well-known) {
        deny all;
    }
}
```

Behind Cloudflare, let Nginx restore the visitor address with the `real_ip`
module and leave `TRUSTED_PROXIES` at its default.

`public/robots.txt` names the sitemap with an absolute address. Change it if you
host the panel on your own domain.
