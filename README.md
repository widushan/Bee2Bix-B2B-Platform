# Bee2Bix-B2B-Platform

Bee2Bix — B2B Wholesale & Inventory Ordering Platform built with **Laravel 12**, **Filament 5**, **Laravel Sanctum**, **React**, **TypeScript**, and **Tailwind CSS**.

## Portals
1. **Super Admin Portal (`/admin`)** — Platform onboarding review (`Onboarding → Submissions`), wholesale distributor approval & direct onboarding (`Distributor Management → Distributors`), and subscription control.
2. **Distributor Portal (`/distributor`)** — Wholesale catalog, stock management, shop credit limits, order processing, PDF invoicing, and payment approvals.
3. **Shop Owner Portal (`/shop`)** — Mobile-responsive web ordering, 1-click re-order, credit limit checks, delivery verification, and bank slip uploads.

All roles sign in through the unified login page at `/` and are automatically routed to their assigned dashboard.

## Local Setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
npm run build
php artisan serve
```

## Database Defaults (`.env`)
- `DB_CONNECTION=mysql`
- `DB_HOST=127.0.0.1`
- `DB_PORT=3306`
- `DB_DATABASE=bee2bix`
- `DB_USERNAME=root`
- `DB_PASSWORD=`
