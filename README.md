# Julius Fitness Gym

A gym and fitness club management application built with Laravel 13 and Filament 5.

[![PHP](https://img.shields.io/badge/PHP-8.4-blue)]()
[![Laravel](https://img.shields.io/badge/Laravel-13-red)]()
[![Tests](https://img.shields.io/badge/tests-passing-brightgreen)]()

## Features

- **Member management** — profiles, QR codes, check-ins, Excel import
- **Member self-service** — online sign-up, plan choice, invoice PDFs, QR pass, password change
- **Subscriptions & plans** — renewals, expiry tracking, status sync
- **QR check-in** — scan at the door or at reception, check-out from the phone, one grace entry after expiry
- **Invoicing** — PDF invoices, payment transactions, overdue handling
- **Enquiries & follow-ups** — lead tracking for prospective members
- **Expenses** — gym expense tracking
- **Email notifications** — invoices, receipts, subscription expiry reminders
- **REST API v1** — full CRUD with Sanctum bearer token auth
- **Roles & permissions** — Filament Shield (super_admin, owner, employee, client, member)
- **Multi-locale** — English and Romanian
- **Backup & restore** — ZIP export of database and settings

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 13, PHP 8.4 |
| Admin UI | Filament 5, Livewire 4 |
| Frontend | Tailwind CSS v4, Alpine.js, Vite |
| Auth | Laravel Sanctum, Filament Shield |
| Testing | Pest 4 (feature, unit and browser tests), PHPUnit 12 |
| Database | SQLite (dev) / PostgreSQL (production) |
| PDF | DomPDF |
| Email | Resend |

## Interfaces

| Interface | URL | Audience |
|---|---|---|
| Staff sign-in | `/staff/login` | Admin and office users |
| Admin panel | `/admin` | Staff, managers |
| Office panel | `/office` | Reception (check-ins only) |
| Member portal | `/member` | Self-service for gym members |
| Client portal | `/client` | Linked client accounts; they only reach a panel to replace a temporary password |
| Public check-in | `/checkin/{qrToken}` | Member phones and door scanners |
| Reception scan | `/reception/scan` | QR scanner for front desk |
| REST API | `/api/v1` | External integrations |

### Check-in rules

- A member gets in while a subscription is valid today. A subscription a member chose online stays **pending payment** until its invoice is paid in full, and a pending subscription never opens the door.
- A member whose subscription has expired gets one warning entry per expiry period, then is blocked until renewal.
- A member who just checked in has to wait 30 minutes before the next QR check-in. Check-out is always possible.

## Getting Started

```bash
git clone <repository-url>
cd julius-fitness-gym

composer run setup
php -d memory_limit=512M artisan db:seed --class=WorldSeeder
cp storage/data/settingsData.json.example storage/data/settingsData.json
php artisan app:install

composer run dev
```

## Testing

```bash
php artisan test --compact           # feature and unit tests
./vendor/bin/pest tests/Browser      # browser tests, need Chromium and Playwright
vendor/bin/pint --dirty --format agent
vendor/bin/phpstan analyse
```

Over 580 tests across `tests/Feature/` and `tests/Unit/` run on SQLite in-memory. Browser tests live in `tests/Browser/` and are not part of `php artisan test`.

## Branches and deployment

| Branch | Purpose | Deployment |
|---|---|---|
| `main` | Production ([juliusgym.ro](https://www.juliusgym.ro)) | Manual: redeploy the app in Coolify. A push alone does not update the site |
| `test` | Final stage before production ([beta.juliusgym.ro](https://beta.juliusgym.ro)) | Pushing runs the tests, then deploys to the test server (`deploy-test.yml`) |
| `develop` | Next version | Pushing runs `deploy-beta.yml` (separate server) |

Production runs on a self-hosted Proxmox server: [Coolify](https://coolify.io) builds the `production` target of the `Dockerfile`, with a PostgreSQL database, and Cloudflare serves the domain. `storage/` must be on a persistent volume, because settings and uploads live there.

`ci.yml` checks code style (Pint), known vulnerabilities (`composer audit`) and the test suite on pull requests.

## License

MIT
