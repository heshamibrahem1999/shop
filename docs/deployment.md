# Deployment guide

Production stack: Ubuntu 24.04, Nginx, PHP 8.3+ FPM, MySQL 8 or
MariaDB 10.11+, Redis (cache, sessions, queues, Horizon).

## Server packages

```bash
sudo apt update
sudo apt install -y nginx mysql-server redis-server \
  php8.3-fpm php8.3-mysql php8.3-redis php8.3-gd php8.3-intl \
  php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath \
  supervisor certbot python3-certbot-nginx
```

Create a dedicated database and user (see `docs/database.md` for the
SQL), then deploy the code to `/var/www/shop`.

## Environment checklist (`.env`)

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://shop.example.com
APP_LOCALE=en

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=shop
DB_USERNAME=shop
DB_PASSWORD=<strong password>

CACHE_STORE=redis
SESSION_DRIVER=redis
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=redis
MEDIA_QUEUE=media

MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_FROM_ADDRESS="hello@shop.example.com"
```

Generate `APP_KEY` once (`php artisan key:generate`) and keep it out
of version control. Never run with `APP_DEBUG=true` in production.

## First deploy

```bash
cd /var/www/shop
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan shop:warm-sitemap
sudo chown -R www-data:www-data storage bootstrap/cache public/build
```

Seed only if you want the demo marketplace: `php artisan db:seed`
creates demo accounts with password `password` — change or remove
them before going public.

## Nginx

```nginx
server {
    listen 80;
    server_name shop.example.com;
    root /var/www/shop/public;

    index index.php;
    client_max_body_size 8M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

HTTPS with Let's Encrypt:

```bash
sudo certbot --nginx -d shop.example.com
```

Certbot adds the TLS server block and a renewal timer. The app sends
HSTS automatically on HTTPS requests.

## Queue workers and Horizon

Notifications, mail and product image conversions are queued
(conversions go to the `media` queue via `MEDIA_QUEUE=media`). With
Redis, run Horizon under Supervisor — it manages the `default`
(notifications/mail) and `media` (image conversions) supervisors
defined in `config/horizon.php`, and the dashboard at `/horizon` is
restricted to admin accounts.

`/etc/supervisor/conf.d/shop-horizon.conf`:

```ini
[program:shop-horizon]
process_name=%(program_name)s
command=php /var/www/shop/artisan horizon
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/shop/storage/logs/horizon.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
sudo supervisorctl start shop-horizon
```

Without Redis (small installs), the database queue also works:
`QUEUE_CONNECTION=database` plus a Supervisor program running
`php artisan queue:work --tries=3 --timeout=120`. Local development
and tests fall back to the sync/database drivers, so nothing extra
is needed there.

Failed jobs land in the `failed_jobs` table and the Horizon
dashboard. Inspect with `php artisan queue:failed`, retry with
`php artisan queue:retry all` (or the Horizon UI), and clear with
`php artisan queue:flush`. A failed image conversion only means the
original image is served until conversions are regenerated:
`php artisan media-library:regenerate`.

## Scheduler

One cron entry runs everything (expired-coupon deactivation, team
invitation pruning, abandoned-cart cleanup, daily sitemap warm,
Horizon snapshots):

```cron
* * * * * cd /var/www/shop && php artisan schedule:run >> /dev/null 2>&1
```

## Backups

Nightly database dump plus the uploaded media directory:

```bash
mysqldump --single-transaction -u shop -p shop | gzip > /var/backups/shop-$(date +%F).sql.gz
tar -czf /var/backups/shop-media-$(date +%F).tar.gz -C /var/www/shop storage/app/public
```

Keep at least 14 days, copy them off the server, and test a restore
(`docs/database.md` covers dump/restore) before you need it.

## Deploying updates (near zero downtime)

```bash
cd /var/www/shop
php artisan down --retry=60          # brief maintenance window
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan horizon:terminate        # Supervisor restarts Horizon
php artisan shop:warm-sitemap
php artisan up
```

For true zero-downtime, deploy each release into its own directory
and flip a `current` symlink that Nginx and Supervisor point at;
run migrations before the flip and keep them backward compatible.
