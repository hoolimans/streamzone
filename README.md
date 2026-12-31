# StreamZone

> **Live sports. Movie nights. Your crew.** A social home for sports fans — watch together, comment, and keep up with friends.

StreamZone is a web app where sports fans never have to watch alone. It combines **live sports viewing**, **real-time match chat**, and a **friends/community layer** — plus **MovieNight**, a module for watching movies together while apart.

> **Status:** scaffold complete — modular monolith structure, accounts, Filament admin panel, MovieNight (catalog with previews, personal uploads, rooms, invites, a working video player) and interactive API docs are in place. The rest is built together as a team.

---

## 🎯 The product goal

Watching sport is social, but the tools aren't. Streams are fragmented across broadcasters and apps, group chats are noisy, and friends in different places can't easily watch the same moment together.

**StreamZone's goal is to be the social home for live sports:** one place to follow matches, know where to watch legally, and experience the game with your people — whether that's a live match chat or a MovieNight with friends.

### What success looks like

By the end of the project, a fan should be able to:

- **Create an account and log in** (with verified email, password reset and 2FA support) — _available_
- **Explore the MovieNight catalog** and preview official movies before watching — _available_
- **Upload their own video** and instantly get a private room with a shareable invite link — _available_
- **Start a MovieNight room** for any official movie and invite friends — _available_
- **Watch together in sync** with one host controlling play, pause and seek while everyone else follows — _player and host controls exist; real-time sync is next_
- **Have personal uploads disappear automatically** when their session ends — _planned_
- **Add friends, see who's watching, and chat in real time** — _planned_
- **Follow live matches, scores and official "where to watch" links** — _planned_

And the team (admins) should be able to:

- **Sign in to a separate admin panel** — _available at `/admin` (Filament)_
- **Publish/manage the official movie library and see platform stats** — _available_
- **Invite new users by email** — _available: User Invitations in the admin panel creates a shareable `/invite/{token}` link that lets the person set a name + password and get a regular account_
- **Moderate content and keep the platform legal and safe** — _planned_

### What StreamZone is **not**

- It is **not** a free/pirate streaming site. Only content we own, have a licence for, or that is public/demo (like our seeded open-movie clips) goes on the platform. See `docs/research/free-streaming-sites.md` for why that line matters.
- It is **not** a full Netflix-style catalogue — the social experience is the point.

---

## 🌱 How we get there (open-ended on purpose)

We're a team of four computing students learning Laravel and Vue by building this. The **goal is fixed; the route is ours to figure out.**

**What's fixed (so we don't trip over each other):**

- The product outcomes above and the three boundaries: **Public**, **StreamZone (user)**, **Admin**.
- The modular monolith layout: one Laravel + Inertia/Vue app, `app/Modules/<Module>/` per domain.
- The handshake: Laravel controllers send **props**; Vue pages render them; TypeScript types describe them.
- Safety basics: policies check permissions server-side; private content answers 404; admins are a separate account type.
- Quality gates: `composer test`, `npm run check`, `npm run types:check`, CI, PR + review.

**What's open (decide as pairs, write down what you choose):**

- How to model friends/requests, match data, chat and notifications.
- How to implement synced playback (broadcasting events, drift correction, reconnects).
- How uploads get cleaned up (queued job, sweeper, schedule).
- Video pipeline choices (MP4 now → HLS later?), storage, and later deployment.
- UI/UX decisions, new components, and what to simplify when time is short.

There is no single "correct" answer waiting in a tutorial. Try the obvious approach, keep it small, test it, ask in the group chat when a trade-off shows up, and record decisions in `docs/`.

---

## 🧩 Modules

| Module                     | Status           | What it does                                                                                                                                                                                                                                                            |
| -------------------------- | ---------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Accounts & auth**        | ✅ scaffold      | Users register/login via Fortify (2FA + passkeys backend available), profile & password pages; separate admin accounts                                                                                                                                                  |
| **StreamZone hub**         | ✅ scaffold      | `/dashboard` — the logged-in home that showcases modules and links into them                                                                                                                                                                                            |
| **MovieNight**             | 🚧 in progress   | Catalog with hover video previews, preview player, personal upload → private room, invite links, HTML5 player, host controls + **live playback sync**, **live room chat**, **live presence** (Reverb + Echo), ephemeral-upload cleanup, Filament admin resource + stats |
| **Matches**                | 📋 planned       | Sports, competitions, teams, fixtures, scores, legal "where to watch"                                                                                                                                                                                                   |
| **Room chat**              | ✅ ready         | Real-time chat inside MovieNight watch rooms (Laravel Reverb + Echo). Match chat arrives with the Matches module                                                                                                                                                        |
| **Friends**                | 🚧 backend ready | Friend requests (send / accept / decline / cancel), remove friend, people search, `/friends` page props — UI polish (#12) & "friends watching" presence next                                                                                                            |
| **Notifications**          | 📋 planned       | Friend requests, match starting, replies                                                                                                                                                                                                                                |
| **Admin panel (Filament)** | ✅ scaffold      | `/admin` on a separate admin guard: dashboard stats, official movie CRUD, and User Invitations (email invite → `/invite/{token}` → new user account)                                                                                                                    |

Detailed specs live in [`docs/specs/movienight.md`](docs/specs/movienight.md).

---

## 🛠 Tech stack

| Layer           | Tool                                                           |
| --------------- | -------------------------------------------------------------- |
| Backend         | Laravel 13 (PHP 8.3+)                                          |
| Frontend        | Vue 3 + TypeScript + Inertia.js + Tailwind CSS 4               |
| Auth (users)    | Laravel Fortify                                                |
| Admin panel     | Filament 5 (separate `admin` guard + `admins` table)           |
| Database        | PostgreSQL 16/17                                               |
| Streaming (now) | HTML5 `<video>` + Range-enabled Laravel stream controller      |
| Real-time       | Laravel Reverb + Echo (playback sync, chat, presence)          |
| API docs        | OpenAPI 3 spec + Swagger UI at `/api-docs`                     |
| Checks          | Pint, PHPStan (Larastan), PHPUnit, vue-tsc, Vite+ (`vp check`) |
| CI              | GitHub Actions (Postgres service, PHP 8.4, Node 24)            |

---

## 👥 The team

| Area                                             | People                  | GitHub                                        |
| ------------------------------------------------ | ----------------------- | --------------------------------------------- |
| **Backend** — Laravel, database, Filament, tests | Pempho, Yankho          | `@pempho-k`, `@YNCO10`                        |
| **Frontend** — Vue, TypeScript, Tailwind, UX     | Prince, Rowland, Nelson | `@Cyber-prince-k`, `@Rowl1738`, `@Nlerealest` |

Org: [`hoolimans`](https://github.com/hoolimans) · Repo: [`hoolimans/streamzone`](https://github.com/hoolimans/streamzone)

Everyone works across the stack when needed; `.github/CODEOWNERS` automatically requests the relevant team on PRs. Team guides (installation, backend, frontend, how the halves connect, GitHub workflow) are shared privately and are not stored in the repo.

---

## 🚀 Quick start

**Requirements:** PHP 8.3+ with `pgsql`/`pdo_pgsql` extensions, Composer, Node 22+, PostgreSQL 16+ (or Docker Desktop), Git.

```bash
# 1. Clone
git clone git@github.com:hoolimans/streamzone.git
cd streamzone

# 2. Start PostgreSQL FIRST (Docker option — uses compose.yaml)
docker compose up -d postgres

# 3. Create .env (copy .env.example), install PHP + JS deps, generate key,
#    migrate, publish Filament assets and build assets
cp .env.example .env            # Windows PowerShell: Copy-Item .env.example .env
composer setup

# 4. Seed local accounts + the demo movie catalog
php artisan db:seed

# 5. Run Laravel + Vite + queue worker + logs together
composer dev
```

Then open:

| What                      | URL                                 |
| ------------------------- | ----------------------------------- |
| App (landing page)        | <http://localhost:8000>             |
| User login                | <http://localhost:8000/login>       |
| MovieNight catalog        | <http://localhost:8000/movies>      |
| StreamZone hub            | <http://localhost:8000/dashboard>   |
| Admin panel (Filament)    | <http://localhost:8000/admin/login> |
| **API docs (Swagger UI)** | <http://localhost:8000/api-docs>    |

**Local accounts:** `php artisan db:seed` creates demo user and admin accounts (all with password `password`) — the credentials sheet is shared privately with the team and is gitignored. Seeded accounts are already email-verified. In local dev, outgoing email is written to `storage/logs/laravel.log` (`MAIL_MAILER=log`).

### Everyday commands

| Command                               | What it does                                                                   |
| ------------------------------------- | ------------------------------------------------------------------------------ |
| `composer dev`                        | Runs Laravel server, Reverb (WebSockets), Vite, queue worker and logs together |
| `composer test`                       | Pint format check + PHPStan + PHPUnit tests                                    |
| `composer lint`                       | Auto-format PHP with Pint                                                      |
| `npm run check` / `npm run check:fix` | Lint + format check / auto-fix for JS, TS, Vue, CSS, Markdown                  |
| `npm run types:check`                 | `vue-tsc` type check for Vue + TypeScript                                      |
| `npm run build`                       | Production frontend build into `public/build`                                  |
| `php artisan migrate`                 | Run new migrations                                                             |
| `php artisan migrate:fresh --seed`    | Reset local database + reseed demo data                                        |
| `php artisan db:seed`                 | Seed accounts, admins and the demo movie catalog                               |
| `php artisan route:list`              | List every route                                                               |
| `php artisan test --filter=SomeTest`  | Run a single test                                                              |

---

## 📡 API documentation (Swagger UI)

Open **<http://localhost:8000/api-docs>** while the app is running.

- StreamZone is an Inertia monolith, so these are the **web endpoints** (pages, form actions, video streaming) — there's no separate JSON API to maintain.
- The spec is written in OpenAPI 3.0 at [`docs/api/openapi.yaml`](docs/api/openapi.yaml) and covers auth, account settings, MovieNight catalog/rooms/streaming/invitations, and the admin panel entry points.
- The docs explain session-cookie auth, CSRF, Inertia HTML/JSON responses and redirects. "Try it out" works for `GET` endpoints once you're logged in to the app in the same browser.
- Swagger UI is served from `/api-docs` (view: `resources/views/api-docs.blade.php`, static assets in `public/swagger-ui/`).

---

## 🗂 Project structure

StreamZone is a **modular monolith** — see [`docs/architecture/modular-monolith.md`](docs/architecture/modular-monolith.md) for the rules.

```text
app/
├── Models/User.php, Admin.php          Two account types (web guard vs admin guard)
├── Providers/                          App, Fortify and Filament panel providers
├── Http/                               Inertia middleware + account settings controllers
├── Concerns/, Actions/Fortify/         Reusable validation traits + registration/reset actions
└── Modules/MovieNight/                 The MovieNight module (self-contained)
    ├── Actions/                        OpenWatchRoom, StartPersonalMovieNight
    ├── Database/{Migrations,Factories,Seeders}
    ├── Enums/                          MovieStatus, MovieVisibility, RoomKind, RoomStatus, RoomRole
    ├── Filament/                       Admin panel: MovieResource + MovieNightStats widget
    ├── Http/Controllers/User/          Movie, WatchRoom, Stream, RoomInvitation controllers
    ├── Models/                         Movie, WatchRoom, RoomMember, RoomInvitation
    ├── Policies/                       MoviePolicy, WatchRoomPolicy
    ├── Providers/                      MovieNightServiceProvider (routes, migrations, policies)
    └── Routes/web.php                  User-side MovieNight URLs
resources/
├── views/app.blade.php                 The single HTML shell Inertia loads into
├── views/api-docs.blade.php            Swagger UI page
├── css/app.css                         Tailwind + theme tokens
└── js/
    ├── app.ts                          Frontend entry: Inertia app + layout resolver
    ├── layouts/                        PublicLayout, StreamZoneLayout
    ├── pages/public/                   Landing + auth screens
    ├── pages/Dashboard.vue             StreamZone hub
    ├── pages/app/                      Profile, Security
    ├── pages/movienight/               Index (catalog), Show, Upload, Room (player)
    ├── components/                     brand/, public/, ui/ (Button, Card, Input, Label, Badge, Sonner)
    ├── composables/, lib/, types/      Small helpers + prop types
routes/web.php, routes/settings.php     Public + user hub + account routes
database/seeders/DatabaseSeeder.php     Local accounts, admins, demo movies
docs/
├── api/openapi.yaml                    OpenAPI spec (served at /api-docs)
├── architecture/modular-monolith.md    Architecture & boundaries
├── specs/movienight.md                 MovieNight feature spec
└── research/free-streaming-sites.md    Research brief (+ PDF)
```

### Three boundaries

| Interface             | Who                                | Entry                                                                                       |
| --------------------- | ---------------------------------- | ------------------------------------------------------------------------------------------- |
| **Public**            | anyone (guest allowed)             | `/` landing, `/login`, `/register`, password reset/verification screens                     |
| **StreamZone (user)** | logged-in `users` (guard `web`)    | `/dashboard` hub, `/movies` catalog, `/movies/upload`, `/rooms/{code}`, `/settings/profile` |
| **Admin**             | logged-in `admins` (guard `admin`) | `/admin` Filament dashboard, `/admin/movies`                                                |

**Accounts are separated at the database level:** `users` for fans, `admins` for the team. A user account can never enter `/admin`; an admin account is not a user account.

---

## 🗃 Database schema (short version)

| Table              | Purpose                    | Key columns                                                                                                                                                                   |
| ------------------ | -------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `users`            | Fan accounts (Fortify)     | name, email, password, email_verified_at, 2FA columns                                                                                                                         |
| `admins`           | Admin accounts (Filament)  | name, email, password                                                                                                                                                         |
| `movies`           | Official + personal movies | title, slug, synopsis, poster_path, duration_seconds, year, genre, video_path, status (`processing`/`ready`/`failed`), visibility (`public`/`private`), owner_id, uploaded_by |
| `watch_rooms`      | A MovieNight session       | movie_id, host_id, code, name, kind (`party`/`personal`), status (`waiting`/`playing`/`ended`), is_playing, position_seconds, state_updated_at, ended_at                      |
| `room_members`     | Who is in a room           | room_id, user_id (unique together), role (`host`/`guest`), joined_at, left_at, last_seen_at                                                                                   |
| `room_invitations` | Invite links               | room_id, inviter_id, invitee_id, email, token (unique), accepted_at, expires_at                                                                                               |

Plus Laravel's own tables: `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `passkeys`, `migrations`. Full explanation (with the queries each page runs) is in the backend guide.

---

## 🤝 Contributing

We keep `main` always working: **no direct pushes**, small PRs, one approving review, CI green, squash merge. Read [`CONTRIBUTING.md`](CONTRIBUTING.md) for branch naming, commit style, code conventions and the full PR checklist.

- **Branches:** `feat/…`, `fix/…`, `chore/…`, `docs/…`, `refactor/…`, `test/…`
- **Commits:** `type: short summary` (e.g. `feat: add room chat sidebar`)
- **Before a PR:** `composer test` · `npm run check` · `npm run types:check`
- **CI:** GitHub Actions runs the same checks against a real Postgres service on every push and PR.
- **Issues:** use the bug report / feature request templates; link `Closes #<issue>` in PR bodies.

---

## 📚 Documentation in this repo

| Doc                                                                              | What's inside                                                                |
| -------------------------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| [`docs/architecture/modular-monolith.md`](docs/architecture/modular-monolith.md) | Boundaries, module layout, rules, request flows                              |
| [`docs/specs/movienight.md`](docs/specs/movienight.md)                           | MovieNight features, data model, access rules, build phases                  |
| [`docs/api/openapi.yaml`](docs/api/openapi.yaml)                                 | OpenAPI spec for every endpoint                                              |
| [`docs/research/free-streaming-sites.md`](docs/research/free-streaming-sites.md) | How pirate streaming sites operate, enforcement & what to do legally (+ PDF) |
| `docs/guides/`                                                                   | Team guides (shared privately, not committed)                                |

---

## License

MIT — see [LICENSE](LICENSE).
