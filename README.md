# Shop

A multi-vendor marketplace built with Laravel and Livewire. Vendors can
register, manage their storefront presence and product catalog, and access a
vendor dashboard, while shoppers browse categories, flash deals, trending
products, new arrivals, featured products, and top vendors.

## Stack

- PHP 8.4 and Laravel 13
- Livewire, Tailwind CSS 4, and Vite
- MySQL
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

Configure the database connection in `.env` before running migrations.

## Development

```bash
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse
npm run dev
```

Architecture notes live in `docs/architecture/`.
