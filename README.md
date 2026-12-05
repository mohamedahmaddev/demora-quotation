# DEMORA Quotation System

Internal admin panel for **DEMORA Office Furniture** (Cairo, Egypt) to manage the product
catalog and issue branded, printable Arabic quotations as PDF.

## Features

- **Quotations** — full CRUD with a live builder: pick a company, add products (image,
  quantity, editable unit price), and see subtotal, discount, 14% VAT and grand total
  update instantly. Quotation numbers are generated as `Q-YYYY-####`, incrementing per year.
- **Print & PDF** — every quotation has a print view (`/quotations/{id}/print`) and a PDF
  download (`/quotations/{id}/pdf`) rendered in RTL Arabic with DEMORA branding
  (phones, email, location, taglines) and configurable terms & conditions.
- **Settings** — the quotation terms & conditions are editable from the admin panel
  (Settings → Terms) without touching code.
- **Catalog** — products (with images, SKU, pricing, stock) organized by categories,
  and companies (clients) with contact details.
- **Dashboard** — live counts and the most recent quotations.

## Stack

- Laravel 12 / PHP 8.4
- SQLite locally, PostgreSQL in production (Render + Neon)
- mPDF (`mpdf/mpdf`) for RTL Arabic PDF generation
- Tailwind CSS (CDN) + Material Symbols

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed   # seeds an admin user; set ADMIN_EMAIL / ADMIN_PASSWORD first
php artisan serve
```

The seeder reads `ADMIN_NAME`, `ADMIN_EMAIL` and `ADMIN_PASSWORD` from the environment
(a random password is generated and printed if `ADMIN_PASSWORD` is unset). Set
`SEED_DEMO=true` to also seed demo categories, products and companies.

Default admin (when seeded with defaults): `admin@demora-furniture.com`.

## Testing

```bash
php artisan test
```

Feature tests cover quotation numbering, totals, print/PDF rendering and product
management.

## Deployment (Render)

The repo ships a `Dockerfile` (nginx + PHP-FPM) used by the Render web service:

1. Create a Render web service from this repo, runtime **Docker**.
2. Set environment variables: `APP_URL`, `DB_CONNECTION=pgsql`, `DB_URL`
   (or the individual `DB_*` vars), `ADMIN_EMAIL`, `ADMIN_PASSWORD`, and
   optionally `SEED_DEMO=true`.
3. Deploy. The entrypoint runs migrations and the seeder automatically.

## Contact (DEMORA)

- Phones: 01026347050 / 01029601740
- Email: demorafurniture123@gmail.com
- Location: Cairo, Egypt
