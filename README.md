# DGM Alumni — সুবর্ণজয়ন্তী উদযাপন

Website for the golden jubilee (50 years) celebration and alumni reunion of
দারোগারহাট আবুল কাশেম ইসলামিয়া আলিম মাদ্রাসা.

Built with **Laravel 13 + Blade**. Page content is static; only the alumni
registration form is dynamic (validated and saved to the database).

## Requirements

- PHP **8.3+** (note: XAMPP's bundled PHP 8.1 is too old — use Homebrew PHP or a newer XAMPP)
- Composer
- MySQL / MariaDB

## Setup

```sh
composer install
cp .env.example .env
php artisan key:generate
# create the database first, e.g.:
# CREATE DATABASE dgmalumni CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
php artisan migrate
php artisan storage:link   # makes uploaded photos publicly accessible
php artisan serve          # http://localhost:8000
```

Run the tests with `php artisan test`.

## Where things live

| What | Where |
| --- | --- |
| Shared page layout (`<head>`, fonts, CSS/JS) | `resources/views/layouts/app.blade.php` |
| Home page | `resources/views/home.blade.php` |
| Registration page | `resources/views/register.blade.php` |
| Logo partial | `resources/views/partials/brand.blade.php` |
| CSS, JS, images | `public/assets/` |
| Gallery / memory-wall photos and event date | top of `public/assets/js/main.js` |
| Routes | `routes/web.php` |
| Registration validation (Bangla messages, phone normalisation) | `app/Http/Requests/StoreRegistrationRequest.php` |
| Registration saving | `app/Http/Controllers/RegistrationController.php` |
| Registrations table | `database/migrations/*_create_registrations_table.php` |

## Registration

- Required: name, last class, batch/year, mobile number. Everything else is optional.
- Mobile numbers accept Bangla or English digits, spaces/dashes and `+88`, and are
  stored as `01XXXXXXXXX`. One registration per mobile number.
- Photos (JPG/PNG/WEBP, max 4 MB) are stored in `storage/app/public/registrations`.
- Submissions are rate-limited to 10 per minute per visitor.
- Old static URLs (`/index.html`, `/register.html`) redirect to the new routes.
