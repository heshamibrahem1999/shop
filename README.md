# Shop

A multi-vendor marketplace built with Laravel and Livewire. Vendors can
register, manage their storefront presence and product catalog, and access a
vendor dashboard, while shoppers browse categories, flash deals, trending
products, new arrivals, featured products, and top vendors.

## Stack

- PHP 8.4 and Laravel 13
- Livewire, Tailwind CSS 4, and Vite
- SQLite for local development, MySQL 8 / MariaDB 10.6+ in production
- Laravel Horizon, Sanctum, and Scout
- Spatie Media Library and Spatie Permission (with teams)

## Getting started

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

SQLite is the default in `.env.example`. To run on MySQL or MariaDB
instead, follow [docs/database.md](docs/database.md), which covers
server setup, a least-privilege database user, backups, and rolling
back to SQLite.

## Development

```bash
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse
npm run dev
```

The storefront speaks English and Arabic (full RTL), and a Sanctum
JSON API is available under `/api/v1` — see [docs/api.md](docs/api.md).
Production deployment (Nginx, PHP-FPM, MySQL, Redis, Horizon,
scheduler, backups) is covered in
[docs/deployment.md](docs/deployment.md). Architecture notes live in
`docs/architecture/`.
