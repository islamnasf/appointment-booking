# Cadence — Appointment Booking System

A production-shaped booking system for service businesses, built with **Laravel 13** and **Livewire 4**.
Customers pick a service, see only the slots that are actually free, and confirm in one screen; staff
get a week calendar, a filterable booking list, and full control over services and opening hours.

**Live demo:** https://cadence-booking.onrender.com
**Demo login:** `admin@cadence.test` / `password` (staff dashboard) · `customer@cadence.test` / `password`

---

## What it does

**Public booking**
- Service catalogue with duration, price and the next open slot per service.
- Month calendar that only highlights days with real openings, and a slot list that only shows
  times that fit the service duration inside the opening window.
- Minimum lead time (30 minutes) so nobody books a slot that already started.
- One-screen booking with a live summary, guest checkout, and an automatic account link when the
  customer is logged in.

**No double bookings**
- Every slot is re-checked inside a database transaction with a row lock at the moment of confirm,
  so two people pressing "book" on the same slot cannot both win.
- Overlap detection is interval-based (`starts_at < new_end AND ends_at > new_start`), not just
  equality on the start time, so a 60-minute service blocks the 30-minute slot inside it.
- Cancelling an appointment releases the slot immediately.

**Email confirmation**
- A responsive HTML confirmation email (reference, service, date, time, duration) is sent the moment
  the booking is created. Uses Laravel Mail, so any driver works — `log` in local/demo, SMTP in
  production.

**Staff dashboard**
- Week calendar with per-service colours and a click-through detail drawer.
- All-bookings table with search (name / email / reference), status filter, service filter and
  pagination.
- Confirm, cancel and complete actions, guarded by policies.

**Services & availability**
- Admin CRUD for services: name, description, duration, price, colour, active flag.
- Weekly availability windows per service (any number of windows, any day of week).
- A service with existing bookings can be paused but not deleted, so history is never orphaned.

**Roles**
- `admin` — everything, including services.
- `staff` — dashboard and booking actions.
- `customer` — own bookings only; can cancel their own upcoming appointments.

## Tech stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel 13 (PHP 8.3+) |
| Interactivity | Livewire 4 (no custom JS for the booking flow) |
| Database | SQLite for local dev, PostgreSQL in production |
| Auth | Laravel session auth, role column, policies |
| Mail | Laravel Mailables + Blade email templates |
| Tests | PHPUnit 12 feature + unit tests |
| Deploy | Docker (php:8.3-apache) on Render |

## Screenshots

![Booking flow](docs/screenshots/booking.png)
![Staff dashboard](docs/screenshots/dashboard.png)
![Services and availability](docs/screenshots/services.png)

## How the slot engine works

`App\Services\SlotGenerator` turns a service's weekly availability windows into concrete slots:

1. Take the windows that match the requested weekday.
2. Walk each window in steps of the service duration (`09:00 → 09:30 → 10:00 …`).
3. Drop slots inside the lead time, or that overlap an existing pending/confirmed appointment.
4. Return labels plus the exact start/end instants, so the same generator powers the day list, the
   month availability map and the final validation in `App\Services\BookingService`.

`BookingService::book()` then re-validates and inserts inside `DB::transaction()` with
`lockForUpdate()`, so the check and the insert cannot be interleaved by another request.

## Run it locally

```bash
git clone https://github.com/islamnasf/appointment-booking.git
cd appointment-booking

composer install
cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate --seed

php artisan serve
```

Open http://localhost:8000. Seeded accounts:

| Role | Email | Password |
| --- | --- | --- |
| Admin | admin@cadence.test | password |
| Staff | staff@cadence.test | password |
| Customer | customer@cadence.test | password |

Mail is set to the `log` driver by default, so confirmation emails land in `storage/logs/laravel.log`
instead of an inbox. Point `MAIL_*` at any SMTP provider to send for real.

## Tests

```bash
php artisan test
```

Covers the booking flow, conflict prevention (same slot, mid-slot overlap, cancelled slots being
released), lead-time rules, policies and role access, and the auth flows.

## Deployment

The included `Dockerfile` builds a production image (Apache + PHP 8.3, `pdo_pgsql`, cached config,
routes and views). `docker/entrypoint.sh` maps Apache to Render's `$PORT` and runs migrations on
each deploy.

Environment variables used in production:

```
APP_ENV=production
APP_DEBUG=false
APP_KEY=<32-byte base64 key>
APP_URL=https://<your-app>.onrender.com
APP_TIMEZONE=Africa/Cairo
DB_CONNECTION=pgsql
DB_URL=postgresql://user:password@host/db?sslmode=require
SESSION_DRIVER=database
CACHE_STORE=database
MAIL_MAILER=log
```

## Project layout

```
app/
  Livewire/BookingWizard.php          # public booking flow (service → date → slot → details)
  Livewire/Admin/BookingBoard.php     # staff calendar, list, filters, actions
  Livewire/Admin/ServiceManager.php   # services + weekly availability
  Services/SlotGenerator.php          # availability → bookable slots
  Services/BookingService.php         # transactional booking, confirm, cancel
  Policies/                           # AppointmentPolicy, ServicePolicy
  Mail/AppointmentConfirmed.php
database/
  migrations/                         # users(+role), services, availabilities, appointments
  seeders/DatabaseSeeder.php          # demo services, availability and bookings
tests/
  Feature/BookingFlowTest.php
  Feature/BookingConflictTest.php
  Feature/AdminAccessTest.php
  Feature/AuthenticationTest.php
  Unit/SlotGeneratorTest.php
```

---

Built by [Islam Nasef](https://github.com/islamnasf) — Laravel / PHP / Livewire.
