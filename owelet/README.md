# OWELET: Your Store's Utang. Organized.

A Web-Based Utang Management and Point-of-Sale System for Small-Scale Retail Businesses.

Source code for **Appendix A (Complete Source Code)** of the Owelet capstone documentation —
Jash Rey H. Galon, University of Bohol, CS Elective 1 Lab (CSE 314T Lab).

## Tech stack
PHP 8.3+ · Laravel 13 · MySQL · Blade views · vanilla JavaScript / CSS · Web Push (PWA)

## Main features
- Customer records and utang (credit) ledger with itemized utang, payments and interest settings
- Point-of-sale (sales, expenses, item inventory with categories)
- Reminders by SMS and web-push phone alerts for overdue accounts
- Reports and daily summary
- Multi-user accounts with admin approval, Google sign-in, profile and login history
- In-app tutorial

## Repository layout
| Path | Contents |
|---|---|
| `index.php`, `.htaccess` | Public front controller (the app lives in `owelet-app/`, since InfinityFree serves only `htdocs`) |
| `css/`, `js/`, `img/`, `media/` | Public assets |
| `owelet-app/app/` | Models, Controllers, Services, Middleware, Requests, Console commands |
| `owelet-app/routes/` | `web.php`, `console.php` |
| `owelet-app/resources/views/` | Blade templates |
| `owelet-app/database/` | Migrations, seeders, phpMyAdmin upgrade `.sql` scripts |
| `owelet-app/config/` | Configuration files |

## Setup
```bash
cd owelet-app
composer install
cp .env.example .env        # then fill in your database details
php artisan key:generate
php artisan migrate
```
Upload the contents of this repo into `htdocs/` on the host (keep `owelet-app/` beside `index.php`).
If `php artisan` is unavailable, run the `owelet-app/database/*-upgrade.sql` files in phpMyAdmin.

## Notes
`vendor/`, `.env` (credentials), logs and compiled views are intentionally not included.
The promo videos (`media/*.mp4`) are also left out to keep the repository small.
