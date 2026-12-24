# DGM Alumni — সুবর্ণজয়ন্তী উদযাপন

Website for the golden jubilee (50 years) celebration and alumni reunion of
দারোগারহাট আবুল কাশেম ইসলামিয়া আলিম মাদ্রাসা.

Built with **Laravel 13 + Blade**. Page content is static; the alumni
registration form is dynamic (validated, saved to the database) and the
registration fee is paid through **bKash** (Dynamic Charging – Payment Only).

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

In production, also add the scheduler cron (it settles unfinished bKash payments every 5 minutes):

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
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

## Admin panel (`/admin`)

Built with Filament 5. Create the first admin with:

```sh
php artisan make:filament-user
```

| Section | What it's for |
| --- | --- |
| Dashboard | Totals: online vs offline × paid vs unpaid, money collected (bKash vs offline), registrations per batch, per class, per volunteer |
| Registrations | Search (name, mobile, father, reg. no., form no., TrxID/receipt), filter (source, fee, batch, class, volunteer, method, location, date), **Group by** batch/class/source/volunteer with counts, **Export CSV** of the filtered rows (opens in Excel with Bangla intact) |
| Add offline registration | Typing in paper forms. Field order follows the paper form; **Create & create another** remembers the volunteer, date and payment method for the next form. Optional "Paid ৳500" records the offline payment at the same time |
| Registration page | Record payment, Send via WhatsApp (login details), Show / reset password, Copy details, Verify page, payment history (offline payments recorded by mistake can be undone) |
| Payments | Ledger of all payments with totals — for cash reconciliation per volunteer |
| Volunteers | People who take paper registrations and collect fees (they don't log in) |
| Admin users | Admin logins; deactivate instead of deleting |

Every offline entry records the volunteer who collected it and the admin who typed it.

## Alumni login, registration card and batch list

- Every registration gets a **Registration ID** (`DGM-00042`) and an **8-digit password**.
  Online: shown on the payment success page. Offline: admins send it with **Send via WhatsApp**.
- `/login` (mobile + password) → `/me`: registration card with QR code (print / screenshot).
- `/me/batch`: read-only list of the same batch — paid members with photo, profession and location;
  phone/WhatsApp only for those who chose to share it; unpaid batchmates by name only.
- `/me/profile`: edit own basic info (not mobile, class, batch or payment). `/me/password`: change password.
- Only **paid** registrations count as valid (card, batch list). Unpaid alumni see their status and a pay button.
- The card's QR opens `/verify/<id>` — a public page showing ✅ valid / ❌ unpaid for event check-in.

**About passwords:** generated passwords are stored hashed (for login) **and encrypted with `APP_KEY`**
so admins can read them back and resend them. Every admin reveal is logged. If an alumnus sets their own
password, the readable copy is deleted and admins can only reset it. Keep `APP_KEY` secret.

## Golden Jubilee photo frame (`/golden-jubilee/photo-frame`)

Public page where anyone puts the jubilee frame on their profile photo. Everything runs in the
visitor's browser: photos are never uploaded or stored. Files: `resources/views/photo-frame.blade.php`,
`public/assets/js/photo-frame.js`, `public/assets/css/photo-frame.css`.

**Replacing the frame with official artwork:** the current frame is a placeholder. Replace this one file,
keeping the same name:

`public/assets/images/frames/golden-jubilee-frame.png`

- 1080 × 1080 px PNG, **transparent** where the photo should show. Keep it under about 800 KB.
- Facebook crops profile photos to a circle, so keep all text and the logo inside a centred circle of 1080 px.
- No code change is needed: the editor finds the transparent area by itself, and visitors get the new file at once.
- `golden-jubilee-frame.svg` next to it is the editable source of the placeholder (not used by the website).

## bKash payment (registration fee)

**Flow:** registration form → saved as `unpaid` → pay page (৳500 + bKash service charge,
shown by bKash) → bKash checkout (wallet, OTP, PIN) → back to `/payment/bkash/callback`
→ server executes and verifies → result page with the bKash TrxID.
People who didn't finish can pay later at `/register/pay` with their mobile number.

**Configuration (`.env` only — never commit credentials):**

```
BKASH_ENABLED=true
BKASH_BASE_URL=https://sbdynamic.pay.bka.sh/v1   # production URL comes from bKash
BKASH_USERNAME=
BKASH_PASSWORD=
BKASH_APP_KEY=
BKASH_APP_SECRET=
REGISTRATION_FEE=500
```

With `BKASH_ENABLED=false` the form works as before (no payment step).

**How it stays safe**

- A payment counts only after *our server* calls bKash Execute/Query and gets
  `Completed` **and** the amount, invoice number and paymentId match. The
  `status=success` in the callback URL is never trusted.
- The fee comes from config, never from the browser. Each payment gets a unique invoice number.
- Callback and reconciliation lock the payment row, so a payment can't be processed twice.
- The bKash token is cached encrypted and reused (bKash allows only 2 grants per hour).
- Every bKash call is stored in `bkash_api_logs` with credentials and tokens redacted
  (useful for bKash's sandbox validation step).
- Pay and result pages use signed, expiring URLs with random (ULID) ids. Start-payment,
  callback and pay-later lookup are rate-limited.
- 30-second timeouts and TLS 1.2+ on every call. If Execute doesn't answer, Query decides.

**Commands**

| Command | What it does |
| --- | --- |
| `php artisan bkash:reconcile` | Settles payments whose customers never came back (runs every 5 min via the scheduler). |
| `php artisan bkash:search <trxID>` | Looks up a bKash transaction. |

**Where the code is:** `config/bkash.php`, `app/Services/Bkash/BkashClient.php` (API calls),
`app/Services/PaymentService.php` (rules and verification), `app/Http/Controllers/PaymentController.php`,
`resources/views/payment/`, tests in `tests/Feature/BkashPaymentTest.php`.

**Sandbox testing:** use the test wallets and PIN/OTP from bKash's onboarding email
(kept outside the repo in `docs/`, which is git-ignored).

### Go-live checklist

1. Finish bKash's sandbox validation (send them API responses from `bkash_api_logs`).
2. Put the production credentials and base URL in the server's `.env`.
3. HTTPS with a valid certificate (bKash requires TLS 1.2+); `APP_URL=https://…`.
4. `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`.
5. PHP 8.3+, `php artisan migrate --force`, `php artisan config:cache`, scheduler cron enabled.
6. Make one small real payment and check it in `payments` and in the bKash merchant portal.
