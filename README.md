# श्री माता पूर्णागिरि धाम यात्रा 2027 — Ticket Booking & Offline Payment Platform

Laravel 12 · PHP 8.2+ · MySQL · Blade · Tailwind CSS 4 · Alpine.js · Lucide · Chart.js · DomPDF

A Hindi/English devotional website where pilgrims register for the Yatra (no login, no online payment), receive a unique
token (`PGY2027-01`) and a printable PDF registration ticket. The organising committee manages everything from a
Super Admin panel: confirmations, **offline** payments (partial payments, discounts, refunds), separate payment receipts,
documents, reports/exports, content and settings. **जय माता दी 🙏**

---

## 1. What is included

| Area | Features |
|---|---|
| Public site | Home (hero, countdown, welcome text, 3 destination cards, timeline, instructions, CTA, gallery, FAQ, organizer), About, 3 dedicated destination pages, Schedule, Gallery, Contact, Terms, Privacy, sticky nav, floating *Book* + WhatsApp buttons, Hindi/English switch, `sitemap.xml`, `robots.txt`, OG/meta tags |
| Booking | No-login form, Hindi validation, CSRF, double-submit protection, duplicate-passenger detection (same mobile can register many family members), seat limit, on/off switch, privacy consent, token generation, Thank-You page, ticket PDF (download/print) |
| Status check | Token + mobile + **OTP** (or private access link shown after registration), rate-limited, no data leak on wrong input, never shows ID data |
| Payments | Per-passenger fee, discount, partial payments, balance, method (Cash / Manual UPI / Bank / Other), reference, remarks, refunds, payment history, **separate** receipt per payment (`RCP2027-01`) – a receipt can only exist after a payment is recorded |
| Admin | Dashboard (15 stats + 5 charts + recent bookings/payments), bookings table (search, sort, filters, pagination, archive), add/edit passenger, confirm/cancel/complete with history, documents (private streaming + audit), schedule, destinations (all fields + banner), gallery, website content & FAQs, settings, reports (Excel/CSV/PDF/Print), audit log, profile & password |
| Security | Encrypted Aadhaar, private storage, masked display, role middleware, login throttling, security headers, CSV-injection guard, audit log, retention command |

## 2. Local installation (Windows / XAMPP or any OS)

Requirements: PHP ≥ 8.2 (extensions: `gd`, `mbstring`, `pdo_mysql`, `fileinfo`, `zip`, `xml`, `openssl`), Composer, Node 20+, MySQL/MariaDB.

```powershell
composer install
copy .env.example .env          # then edit DB_* values (and set APP_ENV=local, APP_DEBUG=true for development)
php artisan key:generate
# create an empty database first:  CREATE DATABASE purnagiri CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
php artisan migrate --seed      # schedule, 3 destinations, sample gallery
php artisan storage:link
npm install
npm run build                   # or: npm run dev
php artisan yatra:create-admin  # creates the Super Admin (asks for name, email, password)
php artisan serve               # http://localhost:8000
```

Optional demo data (fictional passengers + payments + a demo admin whose random password is printed once; **never in production**):

```powershell
$env:SEED_DEMO="true"; php artisan migrate:fresh --seed
```

Run the automated tests (uses in-memory SQLite, 30 tests): `php artisan test`

### First things to do in the admin panel
1. **Website Settings** – set the real ticket price, seat limit, organizer name/mobile/WhatsApp/email/address, logo and Mata Rani banner. *(The seeded price of ₹1500 and the phone/e-mail values are placeholders.)*
2. **Destination Management** – review/replace the seeded descriptions with verified information and upload real photographs. The seeded texts are deliberately short, general and flagged "to be verified"; nothing in them was invented – please verify before publishing.
3. **Yatra Schedule** – confirm dates/times (seeded from the brief).
4. Decide on **identity collection** (see §5).

## 3. Booking workflow

Register → token `PGY2027-01` generated (inserted in a transaction, DB-level `UNIQUE`, created under a cache lock so simultaneous bookings never collide) →
status **Registered** / payment **Pending** → Thank-You page + PDF ticket → committee calls the passenger → payment collected offline →
admin records it (*Booking → Record offline payment*) → receipt `RCP2027-…` is generated → passenger can see the new balance and download the receipt.
Booking status (Registered/Confirmed/Cancelled/Yatra Completed) and payment status (Pending/Partially Paid/Paid/Refunded) are independent; every change is stored with time and user in `booking_status_histories`.

## 4. Documents

* **Registration ticket** (`pdf/ticket.blade.php`): token, passenger, masked ID, schedule, status, QR (opens the booking in the admin panel for authorised staff), signature box. Prints **"REGISTRATION TICKET – PAYMENT PENDING"** until paid.
* **Payment receipt** (`pdf/receipt.blade.php`): receipt no., token, fee, amount received, total paid, balance, method, date, signature.
* Hindi text in PDFs: DomPDF cannot shape complex scripts, so PDFs use English titles (editable per schedule row: *Title (English)*) and only simple Devanagari (e.g. "जय माता दी", names) using the bundled Noto Sans Devanagari font. Complex conjuncts in long Hindi names may look imperfect in PDF/Excel-PDF reports; use the browser **Print** view when exact Hindi typography matters.

## 5. Aadhaar / identity documents — privacy & legal notes

* **Collection is OFF by default** (`Website Settings → Identity document collection`). Turn it on only when lawfully necessary.
* Options: mandatory/optional upload, alternative IDs (Voter ID, Driving Licence, Passport, other), optional 12-digit Aadhaar number.
* Aadhaar numbers are **AES-256 encrypted** (Laravel `Crypt`, key = `APP_KEY` — back it up!), only the last 4 digits are stored in clear text, duplicates are detected via an HMAC (no plain number). Everywhere (tables, reports, tickets) only `XXXX XXXX 1234` is shown.
* Uploads (JPG/PNG/PDF ≤ 5 MB, MIME-checked) go to `storage/app/private/documents/…` — **not** web-accessible; they are streamed only to a logged-in Super Admin and every view/download/delete is written to the Audit Log.
* No UIDAI verification is performed and none is claimed.
* **Retention**: `php artisan yatra:purge-personal-data` (scheduled daily) deletes documents and encrypted numbers N days after the return date (setting `retention_days`, default 180). `--dry-run` previews.
* This software helps with, but does not replace, legal compliance (Aadhaar Act 2016 & regulations, Digital Personal Data Protection Act 2023, etc.). Have the committee's privacy notice and purpose reviewed by a qualified advisor.

## 6. Security checklist (production)

`APP_ENV=production`, `APP_DEBUG=false`, HTTPS (forced in production), `SESSION_SECURE_COOKIE=true`, strong DB password, keep `.env` and `storage/` outside web access, do not commit `.env`.
Admin login: 5 attempts / 5 min per e-mail+IP; passwords ≥ 6 chars (simple passwords such as 123456 are allowed, by owner decision — use stronger ones in production); public booking-status is rate-limited (5/min/IP, OTP locked after 5 wrong tries); public admin registration does not exist.
**Not implemented:** two-factor authentication for admins (marked optional in the brief). Real SMS delivery: `App\Services\SmsSender` only logs OTPs (masked in production) until you plug in your SMS provider (MSG91/Twilio/etc.). Until then use the private link shown on the Thank-You page, or deploy an SMS provider before launch.

### Backup & recovery
Daily DB dump + copy of `storage/app/private` and `storage/app/public`, **and** your `.env`/`APP_KEY` (needed to decrypt Aadhaar numbers):

```bash
mysqldump -u USER -p --single-transaction purnagiri | gzip > purnagiri-$(date +%F).sql.gz
```
Restore: `gunzip < file.sql.gz | mysql -u USER -p purnagiri`. On cPanel use *Backup Wizard* / a cron job running the line above.

## 6-b. Seat numbers

Every seat-holding booking gets a seat number in booking order (01, 02, 03 …), shown in the admin list, booking page, thank-you / status pages, the PDF ticket and the passenger-list report.
Cancelled and deleted bookings hold **no** seat, and everyone after them moves up automatically (cancel seat 02 → 03 becomes 02, 04 becomes 03). A restored or un-cancelled booking returns to its original booking-order position.
The numbers are recalculated by `App\Services\SeatService` on every create / status change / delete / restore. If you ever change data directly in the database, run `php artisan yatra:renumber-seats`.
Because numbers move, tell passengers the seat is final only when the committee confirms it. Printed tickets keep the number they had when printed.

## 6-c. Mobile app experience (PWA)

The whole site and the admin panel are mobile-first and installable like an app.

- **Phones:** sticky header, an app-style bottom navigation (Home / Schedule / Book / Status / More) on the public site, and a permission-aware quick bar (Dashboard / Bookings / New booking / Payments / Menu) in the admin. The admin quick bar only shows shortcuts the signed-in user is allowed to use.
- **Admin tables** turn into stacked cards on phones; the permission matrix becomes one tap-friendly card per module (same state as the desktop table). Filter bars use two columns.
- **Install:** `/manifest.webmanifest` (standalone display, maroon theme colour, 192/512/maskable icons, home-screen shortcuts), iOS home-screen icon and launch screens. Chrome/Android shows an *Install app* button in the *More* / *Menu* sheet; on iPhone use Safari → Share → *Add to Home Screen*.
- **Service worker** (`/sw.js`, served by Laravel so it works on a domain root and under a sub-folder): caches only static files (built CSS/JS/fonts, images, icons). HTML pages are never cached, and `/admin`, tickets, receipts, status pages, downloads and PDFs are explicitly excluded. When offline it shows `/offline`. A service worker needs **HTTPS** in production (localhost is allowed).
- **Icons/splash** live in `public/pwa/`. To use your own artwork replace those PNG files (keep the names and sizes). The icon and splash use the Mata Rani illustration.
- After changing CSS/JS run `npm run build`; the service worker version changes automatically with each build.

**Install buttons on the public site:** "ऐप इंस्टॉल करें" appears in the header, on the home hero, in the phone *More* menu and the footer, plus a page `/install-app` with Android / iPhone / Computer steps. One tap opens the browser's own install dialog when available; otherwise a popup shows the steps (iPhone has no one-tap prompt). Needs HTTPS in production.

## 6-d. Yatri ID cards

Every non-cancelled booking can have a printable ID card (PVC / Aadhaar-card size, CR80 **85.6 × 54 mm landscape**, front + back).

- **One passenger:** open the booking → **🆔 Download ID Card**, or **ID Card** in the bookings list.
- **Many / all passengers:** **All Bookings** (and the Confirmed / Pending lists) → **🆔 ID Cards (n)**. It follows the filters currently applied (search, gender, status, dates). Choose *A4 sheet* (4 passengers per page; each passenger's FRONT and BACK sit side by side on one row, with corner crop marks, so you can cut and paste back to back) or *One card per page* (page size = the card, 85.6 × 54 mm, for PVC card printers). A PDF holds at most 100 cards; larger lists get one menu entry per block.
- **Front:** Yatra name + logo, Mata Rani image, seat number, booking and payment status, passenger name, booking token, mobile, age/gender, **masked** Aadhaar (last 4 digits), departure date/time, verification QR, signature line. **Back:** Yatra schedule, address, instructions, organiser contact.
- The logo and the Mata Rani image come from *Website Settings*. The full Aadhaar number and the uploaded document are never printed.
- Needs the `tickets.download` permission and respects each staff member's data scope. Every download is written to the audit log. Cancelled bookings are skipped.
- Add `&format=html` to either URL for a browser-printable preview.

## 6a. Staff, roles & permissions (RBAC)

The Super Admin controls everything from **Staff & Access Control** in the admin sidebar. Nothing is hard-coded: modules, permissions, roles, per-staff overrides and record scopes all live in MySQL and are enforced on every request.

**How a permission decision is made** (`app/Services/AccessService.php`)

1. Account not `active` (inactive / blocked / archived) → **denied**
2. Super Admin → allowed
3. Explicit **deny** override on the staff member → **denied** (beats the role)
4. Explicit **allow** override → allowed
5. Granted by one of the staff member's roles → allowed
6. Anything else → **denied** (deny by default)

Spatie's own Gate integration is switched off (`config/permission.php`) so nothing can bypass step 3. Nothing is cached across requests, so a change applies on the staff member's very next request; the Spatie cache is flushed on every change.

**Catalogue** – `config/access.php` lists the 20 modules and the actions that apply to each (`bookings.view`, `payments.approve`, `documents.view_sensitive` …). `php artisan db:seed --class=RbacSeeder` (or *Module Permissions → Sync catalogue*) copies it into the `permissions` table and creates the 9 template roles. Edit the config and sync to add a permission; roles you already edited are never overwritten.

**Roles** – Super Admin (protected; cannot be edited, deleted or assigned from the web), Admin, Booking Manager, Booking Staff, Payment Manager, Accountant, Document Verification Staff, Report Manager, Custom Staff. The Super Admin can create unlimited roles in *Manage Roles* using the permission matrix (search, select all / none, select a module row, expand / collapse, copy from role, reset).

**Individual overrides** – *Staff → Permissions* shows a tri-state matrix: inherit → allow → deny. Deny always wins.

**Data scope** (per staff member): *All records*, *Own created records* (`created_by`), or *Assigned records only* (rows in `staff_record_assignments`, managed in *Record Assignments*, or `bookings.assigned_to`). Applied in the query (`Booking::visibleTo()`, inherited by payments, refunds, documents, receipts) **and** in the policies, so lists, search, dashboard numbers, reports, exports and direct URLs (IDOR) are all restricted.

**Sensitive data** – without `passengers.view_sensitive` staff see masked mobile numbers and no identity numbers; Aadhaar-type documents need `documents.view_sensitive` in addition to `documents.view` / `documents.download`.

**Escalation rules** – staff cannot change their own role / scope / status / permissions; cannot grant a permission (or a role containing one) they do not hold; cannot touch Super Admin accounts; the Super Admin role is never assignable through the UI; role and permission names from the browser are validated against the database; roles you hold yourself cannot be edited by you.

**Money controls** – every payment stores the collecting staff member and exact time (`recorded_by`, `collected_at`); payments are never deleted; recording one needs `payments.create` **and** `receipts.generate`. Refunds and payment corrections made by staff without `refunds.approve` / `payments.approve` are saved as *pending requests* and only change the books once an approver accepts them (`payment_adjustments`, `refunds.status`). *Staff Payment Reports* shows collections per staff member and lets an approver mark payments as reconciled.

**Accounts** – employee ID (`EMP-0001`) is generated automatically; new and reset passwords must be changed at first login; deactivate / block / archive revokes sessions immediately (database session driver) and `EnsureStaffAccess` re-checks the account on every request; password reset shows the temporary password once and never logs it.

**Logs** – `staff_activity_logs` is append-only (model refuses update / delete) and records staff, action, module, record, old/new values, IP and status (`success` / `failed` / `denied`). Passwords, Aadhaar numbers, tokens and OTPs are masked before storage. Logs are visible only with `audit.view`, and only own entries unless the viewer's scope is *All records*.

**Denied access** – HTTP 403 with “Access Denied – You do not have permission to perform this action. Please contact the Super Admin.” (JSON for API-style requests). Denied attempts are logged.

**Upgrading an existing install:** `php artisan migrate && php artisan db:seed --class=RbacSeeder`. Existing admins keep full access (they are given the Super Admin role). Create the first staff accounts in the admin panel.

Tests: `php artisan test --filter=RbacTest`.

## 6-e. One-click cache clear (no terminal needed)

For hosting without SSH/terminal, open this URL in a browser:

```
https://your-site/cache/clear-cache
```

- It works **without a key**. Optional hardening: set `CACHE_CLEAR_KEY=<random text>` in `.env`; then the URL needs `?key=<that text>` and anything else returns 404.
- Rate-limited to one run per 20 seconds, so it cannot be hammered to slow the site.
- Clears config / route / event / package caches (`bootstrap/cache`), compiled views, the file cache, the application cache and the roles-permission cache, and resets PHP OPcache where allowed. A results page shows each step.
- Runs without a session or database, so it works even when a stale config cache has broken the database connection.
- Never touches database data, uploaded files, sessions or logs. Hidden from `robots.txt`.

## 7. Shared hosting / cPanel deployment

1. cPanel → *MultiPHP Manager*: PHP **8.2+**; enable `gd mbstring pdo_mysql fileinfo zip xml openssl intl`.
2. *MySQL Databases*: create DB + user, grant all privileges.
3. Build locally: `composer install --no-dev --optimize-autoloader` and `npm run build`; zip the project **including** `vendor/` and `public/build/`.
4. Upload & extract **outside** `public_html`, e.g. `/home/USER/purnagiri/`. Make `public_html` serve the app's `public/` folder:
   * Best: point the domain's *Document Root* to `/home/USER/purnagiri/public` (cPanel → Domains).
   * Otherwise copy the contents of `public/` into `public_html/` and edit `public_html/index.php`:
     `require __DIR__.'/../purnagiri/vendor/autoload.php';` and `(require_once __DIR__.'/../purnagiri/bootstrap/app.php')`; also `$app->usePublicPath(__DIR__);` after creating `$app`.
5. Create `.env` (from `.env.example`) in the project root; set `APP_URL`, DB, mail, `APP_KEY` (`php artisan key:generate` via cPanel Terminal or generate locally and paste).
6. Terminal / SSH (or *Run PHP script* in cron): `php artisan migrate --force && php artisan db:seed --force && php artisan yatra:create-admin && php artisan config:cache && php artisan route:cache && php artisan view:cache`.
7. Public storage link: `php artisan storage:link`. If symlinks are disabled, copy/sync `storage/app/public` → `public_html/storage`, or ask the host to enable `symlink()`.
8. Folder permissions: `storage/` and `bootstrap/cache/` writable (755/775).
9. Cron (every minute) for the scheduler (retention purge): `* * * * * /usr/local/bin/php /home/USER/purnagiri/artisan schedule:run >> /dev/null 2>&1`
10. Enable AutoSSL, test: booking → ticket PDF → admin login → record payment → receipt.
11. After launch: change/disable any demo admin, remove `SUPER_ADMIN_*` lines from `.env`.

## 8. Project map

```
app/Services/BookingService.php   token, duplicates, seats, documents, status history, payment-status derivation
app/Services/PaymentService.php   offline payments, receipts, refunds, fees
app/Services/PdfService.php       ticket + receipt PDFs, QR
app/Http/Controllers/…            Public, Booking, Status, Admin/*
app/Console/Commands/…            yatra:create-admin, yatra:purge-personal-data
config/yatra.php                  statuses, methods, default settings (editable in admin)
resources/views/{public,booking,admin,pdf,layouts}
database/migrations, seeders, tests/Feature
```

Tables: `users, bookings, passenger_documents, payments, refunds, booking_status_histories, yatra_schedules, destinations, galleries, settings, audit_logs` (+ Laravel `sessions`, `password_reset_tokens`, `cache`, `jobs`).
Extra columns beyond the brief (all additive): `bookings.access_key / discount_amount / paid_amount / refunded_amount / identity_hash / dedupe_hash / archived_at`, `destinations` content sections, `yatra_schedules.title_en`.

## 9. Known limitations
* Seeded hero/banner art is a stylised illustration, not photographs — upload real Mata Rani/temple photos in Admin (banner, destination banners, gallery).
* Default fee, phone numbers and e-mail are placeholders.
* Admin 2FA and a live SMS gateway are not included (see §6).
* Hindi UI strings outside the main navigation/status labels are Hindi-first; the English switch translates navigation and status labels.
* RBAC: record assignment covers bookings (and, through them, payments / receipts / refunds / documents). Instant "sign out everywhere" needs `SESSION_DRIVER=database`; with other drivers the next-request status check still blocks deactivated accounts. Staff photos need `php artisan storage:link`.
