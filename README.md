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

Architecture notes live in `docs/architecture/`.
