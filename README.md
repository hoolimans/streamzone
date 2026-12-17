# StreamZone

An app for streaming live sports matches while letting you comment and add friends — like a social media app, but built specifically for sports.

> **Status:** early setup — the starter kit (auth, profiles, settings) is in place; sports features are next.

## Tech stack

| Layer        | Tool                                                 |
| ------------ | ---------------------------------------------------- |
| Backend      | Laravel 13 (PHP 8.3+)                                |
| Frontend     | Vue 3 + Inertia.js + TypeScript                      |
| Styling      | Tailwind CSS 4 + shadcn-style components (reka-ui)   |
| Auth         | Laravel Fortify (login, registration, 2FA, passkeys) |
| Database     | PostgreSQL                                           |
| Routing (TS) | Laravel Wayfinder                                    |
| Tests        | Pest / PHPUnit                                       |
| Tooling      | Vite+, Pint, PHPStan (Larastan)                      |

## Getting started

### Prerequisites

- PHP 8.3+ and Composer
- Node.js 22+ and npm
- PostgreSQL 16+ — any of: Docker (`compose.yaml` included), Herd's Postgres service, or a local/native install

### Setup

```bash
# 1. Clone
git clone git@github.com:hoolimans/streamzone.git
cd streamzone

# 2. Install PHP + JS dependencies, create .env, generate app key
composer setup

# 3. Start PostgreSQL (if using Docker)
docker compose up -d postgres

# 4. Run migrations
php artisan migrate
```

If you use your own Postgres instance instead of Docker, update the `DB_*` values in `.env` to match:

```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=streamzone
DB_USERNAME=streamzone
DB_PASSWORD=secret
```

### Running the app

```bash
composer dev
```

This starts the Laravel server, queue worker, log viewer, and Vite dev server together. Then open <http://localhost:8000>.

### Useful commands

| Command                            | What it does                                           |
| ---------------------------------- | ------------------------------------------------------ |
| `composer test`                    | Clear config, check formatting, run PHPStan, run tests |
| `composer lint`                    | Auto-format PHP with Pint                              |
| `npm run check:fix`                | Auto-fix JS/TS/Vue formatting & lint                   |
| `npm run types:check`              | Type-check Vue/TypeScript                              |
| `php artisan migrate:fresh --seed` | Reset the database and reseed                          |

## Project structure

```
app/                     Laravel backend (models, controllers, actions, policies)
bootstrap/               App bootstrapping (routes, middleware, providers)
config/                  Laravel configuration
database/migrations/     Database schema
resources/js/pages/      Inertia page components (Vue)
resources/js/components/ Reusable Vue components (ui/ = base components)
resources/js/layouts/    Page layouts
routes/web.php           Web routes
routes/settings.php      Account settings routes
tests/                   Feature + unit tests (Pest/PHPUnit)
```

## Product plan (MVP)

- [ ] **Auth & profiles** — already provided by the Fortify starter kit; customise profile (avatar, favourite team)
- [ ] **Matches** — browse upcoming/live/finished matches, organised by sport and competition
- [ ] **Live streams** — watch live video on a match page (HLS player; start with embedded/official streams)
- [ ] **Live comments** — real-time match chat using Laravel Reverb + Echo
- [ ] **Friends** — send/accept friend requests, see which friends are watching
- [ ] **Notifications** — friend requests, match starting, replies

## Team

- Pempho-Mackson Kapulula — [@Pempho-Mackson-Kapulula](https://github.com/Pempho-Mackson-Kapulula)
- Yankho Kamphandule — [@YNCO10](https://github.com/YNCO10)

Want to contribute? Read [CONTRIBUTING.md](CONTRIBUTING.md) first.

## License

MIT — see [LICENSE](LICENSE).
