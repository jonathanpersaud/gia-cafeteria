# GIA Cafeteria Account Platform

Prepaid cafeteria accounts for Georgetown International Academy: families top up
a student's balance, counter staff scan a badge and sell, and GIA and the vendor
see balances, sales and parent emails. Built by GoDigital. Requirements are in the
BRD (v1.1) and the clickable prototype.

**Stack:** Laravel 12, PHP 8.2+, MySQL in production (SQLite for local dev and tests).
Plain CSS in `public/css/app.css`, so there is no Node build step on the server.

## Roles

| Role | Signs in with | Area |
|---|---|---|
| GIA Super Admin | email + password + 6-digit email code | `/admin` |
| Health Clinic (optional in MVP) | email + password + code | `/clinic`, no money shown |
| Vendor Manager | email + password + code | `/vendor` |
| Counter Staff | name + 4-digit PIN on the counter device | `/counter` |

Parents don't sign in in phase 1. They receive email only.

## Your first Super Admin account

No password is stored in the code. On a server (Laravel Cloud: environment → **Commands**), run:

```bash
php artisan gia:create-admin you@yourdomain.com --name="Your Name"
```

It prints a one-time temporary password. Sign in with it and you'll be asked to
choose your own. Running it again for the same email issues a new temporary
password (useful if you're locked out). After that, add everyone else from
**Vendors & users** in the app.

## Key rules in the data model

- **Family ID** is `FAMILYNAME-F##` (e.g. `PERSAUD-F01`). The number is unique
  across all families, so a code is never reused under another surname
  (`App\Support\FamilyCode`, `App\Rules\ValidFamilyCode`).
- **Ledger** (`ledger_entries`) is append-only and stores signed whole G$.
  Mistakes are fixed with a void or adjustment row. `students.balance` is a cache
  updated in the same transaction and is not mass-assignable.
- **All balance changes go through `App\Services\LedgerService`**: top-ups
  (split across siblings, `TU-` receipts), counter sales (siblings in one
  all-or-nothing sale; held accounts refused; balances may go negative), voids
  (once per sale) and sibling transfers (`TR-`, parent's request required). Each
  call locks the students in id order inside one transaction.
  `php artisan ledger:verify` checks every cached balance against the ledger.
- **Parent emails** go through `App\Services\ParentNotifier` and are logged in
  `parent_messages` (a failed send is logged unsent, never undoes the money).
  Top-up receipts, low-balance alerts (once, when a child first drops below the
  alert level) and negative-balance alerts.
- **Audit log** records sign-ins, failed sign-in attempts (password, code, PIN),
  password changes and resets, staff account changes and every ledger posting.
  The Super Admin sees the access-related part under **Access log**.
- **Staff accounts**: only the Super Admin adds or changes them. Email-based staff get a
  temporary password and must change it at first sign-in; they can also use
  "Forgot password?" (60-minute email link). Counter staff use a PIN set by GIA.
  The last active Super Admin can't be deactivated, and nobody can deactivate themselves.

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Demo logins (seeded, never in production): `admin@example.test`,
`clinic@example.test`, `manager@example.test`, password `password`. The 6-digit
code is written to `storage/logs/laravel.log` because `MAIL_MAILER=log`.
Counter staff: pick Anita or Ravi at `/counter/login`, PIN `1234`.

## Branches and environments

- `develop` deploys to the **dev** environment on Laravel Cloud (test data, `APP_ENV=staging`).
  Feature pull requests target `develop`.
- `main` will deploy to **production** once GIA is ready. Merge `develop` into `main` to release.

On the dev environment `MAIL_MAILER=log`, so the 6-digit sign-in code is shown on
the code screen instead of emailed. This never happens when `APP_ENV=production`
or when a real mailer is set.

## Deploying on Laravel Cloud

1. In Laravel Cloud, **New application**, connect GitHub and pick this repo.
2. Add a **MySQL database** to the environment (it fills in the `DB_*` settings).
3. Set the mail settings for `cafeteria@giagy.com` in the environment variables.
4. Turn on **deploy on push**, and set the deploy command to `php artisan migrate --force`.
5. Add `cafeteria.giagy.com` as a custom domain when ready, then add the DNS record it gives you.

**Student photos.** Laravel Cloud's own disk is wiped on every deploy, so photos uploaded
there disappear. Before staff upload real photos, attach an **Object storage** bucket to the
environment in Laravel Cloud and set `PHOTO_DISK` to the disk name it gives you (usually `s3`).
Photos are private: they are only served to signed-in staff.

**Weekly summaries.** `gia:weekly-summaries` runs from Laravel's scheduler at 6:30 am Guyana
time. Turn on the **scheduler** for the environment in Laravel Cloud so it runs. Each run sends
last week's summary to as many families as fit in the day's email budget (daily limit minus the
reserve kept for receipts, both on the Settings screen), in surname order, and carries on the
next morning until every family has had it. `php artisan gia:weekly-summaries --dry-run` shows
what would go out.

## Tests

```bash
php artisan test
vendor/bin/pint --test
```
