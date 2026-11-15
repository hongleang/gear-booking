# Gear Booking

A web app for running a camera and production gear hire business. Staff and owners manage the equipment fleet, customers and hire bookings from one dashboard.

Built with Laravel 13, Inertia v3, Vue 3, TypeScript and Tailwind CSS 4.

## Features

- **Authentication:** session-based login and logout, forgot and reset password, and email verification. There is no public registration; users are created by an admin.
- **Users:** list, search, create, edit and delete users. New users get an email to set their password.
- **Equipment:** list, search by name or serial number, filter by category and status, sort and paginate. Create and edit items, and retire them instead of deleting.
- **Roles:** owners and staff. Staff can view, create and edit equipment; only owners can retire it.
- **Money:** daily rates are entered in dollars, stored as integer cents and shown in AUD.
- **Data model:** equipment categories, equipment, customers, bookings and booking items, with demo data.

## Requirements

- PHP 8.3 or newer
- Composer 2
- Node 22 and npm
- SQLite (the default database)

## Setup

```bash
git clone <repo-url> gear-booking
cd gear-booking
touch database/database.sqlite
composer setup
php artisan db:seed
```

`composer setup` installs the PHP and Node dependencies, creates `.env` from `.env.example`, generates the app key, runs the migrations and builds the frontend. `php artisan db:seed` loads the demo data.

Start the app:

```bash
composer dev
```

Then open http://localhost:8000.

### Demo accounts

The seeder creates two verified users, both with the password `password`:

| Email | Role |
| --- | --- |
| `owner@example.com` | Owner |
| `staff@example.com` | Staff |

It also creates 8 equipment categories, 40 equipment items, 20 customers and a spread of past, current and future bookings. No two active bookings share an item on overlapping dates.

To reset the database to the demo data:

```bash
php artisan migrate:fresh --seed
```

This deletes everything in the local database.

## Commands

| Command | What it does |
| --- | --- |
| `composer dev` | Run the app server, queue worker, log tail (Pail) and Vite dev server |
| `composer test` | Run the PHPUnit test suite |
| `composer lint` | Check PHP formatting with Pint |
| `composer lint:fix` | Fix PHP formatting with Pint |
| `composer analyse` | Run Larastan (PHPStan level 7) |
| `npm run lint` | Lint the frontend with ESLint |
| `npm run format` | Format the frontend with Prettier |
| `npm run types` | Type-check Vue and TypeScript with `vue-tsc` |
| `npm run build` | Build the frontend for production |

CI runs the test, lint, analysis, type-check and build steps on every pull request (`.github/workflows/tests.yml`).

## Project layout

| Path | Contents |
| --- | --- |
| `app/Http/Controllers` | Controllers, one per resource |
| `app/Http/Requests` | Form Requests for validation and authorisation |
| `app/Http/Resources` | API Resources that shape data sent to the frontend |
| `app/Policies` | Authorisation policies |
| `app/Data` | Laravel Data DTOs, such as list filters |
| `app/Enums` | `UserRole`, `EquipmentStatus`, `BookingStatus` |
| `resources/js/pages` | Inertia pages |
| `resources/js/components` | Shared Vue components (`ui/` holds the base components) |
| `tests/Feature` | Tests for controllers and endpoints |
| `tests/Unit` | Tests for models and the seeder |

## Conventions

The project is built by one developer supervising AI agents. Working rules live in `.ai/guidelines/working-agreement.md`, and code conventions in `.ai/rules/` (start with `.ai/rules/index.md`). Key points:

- Every controller action is protected by a policy.
- Controllers send API Resources to the frontend, never raw models.
- Money is stored as integer cents.
- Never loosen tests, lint rules or static analysis to get a green build.
