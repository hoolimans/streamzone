# StreamZone — Modular Monolith

StreamZone is a **modular monolith**: one Laravel + Inertia/Vue application split into
self-contained modules by business domain, with strict boundaries between the public site,
the authenticated user interface and the admin panel.

## Account separation (database level)

| Account type | Table    | Model              | Guard   | Auth system         | Can access                                                 |
| ------------ | -------- | ------------------ | ------- | ------------------- | ---------------------------------------------------------- |
| **User**     | `users`  | `App\Models\User`  | `web`   | Laravel Fortify     | Public pages, StreamZone hub, MovieNight, account settings |
| **Admin**    | `admins` | `App\Models\Admin` | `admin` | Filament (`/admin`) | Admin panel only                                           |

- There is **no `is_admin` flag** on users. Admins are a completely separate table,
  model and session guard (`config/auth.php` → `guards.admin`, `providers.admins`).
- A logged-in user visiting `/admin` is sent to `/admin/login` (not authenticated on the
  admin guard). An admin account is not a user account and cannot use the user interface.
- Create admins with `php artisan make:filament-user --panel=admin --name=... --email=... --password=...`.

## Three interfaces & their boundaries

| Interface             | Who                              | Routes                                                                                                                                                 | Frontend                                           | Server boundary                                                                              |
| --------------------- | -------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ | -------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| **Public**            | Everyone                         | `/`, Fortify auth routes (`/login`, `/register`, `/forgot-password`, `/reset-password`, `/verify-email`, `/confirm-password`, `/two-factor-challenge`) | `PublicLayout` + `pages/public/**`                 | `routes/web.php` public section; Fortify views in `FortifyServiceProvider` → `public/auth/*` |
| **StreamZone (user)** | Authenticated `User`s (verified) | `/dashboard`, `/settings/*`, MovieNight routes                                                                                                         | `StreamZoneLayout` (hub, MovieNight, account)      | `auth`/`verified` middleware; module routes in the module provider                           |
| **Admin**             | Authenticated `Admin`s           | `/admin/**`                                                                                                                                            | Filament (Blade/Livewire panel — no Inertia pages) | `AdminPanelProvider` (`authGuard('admin')`, `Filament\Http\Middleware\Authenticate`)         |

Route files:

- `routes/web.php` — public landing (`public/Home`) + authenticated hub (`/dashboard`), requires `routes/settings.php`.
- `routes/settings.php` — account profile & password (authenticated user interface).
- `app/Modules/MovieNight/Routes/web.php` — MovieNight user interface (`/movies`, `/rooms`, `/invitations/{token}`), loaded by `MovieNightServiceProvider` inside `web` + `auth` + `verified`.

The Inertia layout is chosen in `resources/js/app.ts` by page name prefix:

- `public/*` → `PublicLayout`
- everything else (hub, account) → `StreamZoneLayout`

## Module layout

Every module lives under `app/Modules/<ModuleName>/` and owns everything it needs:

```
app/Modules/MovieNight/
├── Actions/                 OpenWatchRoom, StartPersonalMovieNight
├── Database/
│   ├── Factories/
│   └── Migrations/          module tables (loaded by the provider)
├── Enums/                   MovieStatus, MovieVisibility, RoomKind, RoomStatus, RoomRole
├── Filament/
│   ├── Resources/Movies/    MovieResource + Pages + MovieForm + MoviesTable (admin panel)
│   └── Widgets/             MovieNightStats (dashboard stats widget)
├── Http/Controllers/User/   MovieController, WatchRoomController, RoomInvitationController
├── Models/                  Movie, WatchRoom, RoomMember, RoomInvitation
├── Policies/                MoviePolicy, WatchRoomPolicy
├── Providers/               MovieNightServiceProvider (routes, migrations, policies)
└── Routes/web.php           user-interface routes
```

Shared kernel (platform-level, not module-specific): `App\Models\User`, `App\Models\Admin`,
Fortify auth, settings controllers, the StreamZone hub page, public pages, Filament panel
provider, and UI primitives in `resources/js/components/ui/`.

## Rules of the road

1. **A module owns its tables, models, policies, routes, admin resources and user controllers.**
   Other modules talk to it through its Actions/models — never reach into its tables directly.
2. **Scope models to the module namespace** (`App\Modules\MovieNight\Models\...`). Factories live
   in the module and models expose `newFactory()`.
3. **Business workflows live in `Actions/`** — controllers validate, authorize and delegate.
4. **Admin functionality goes in Filament resources/widgets inside the module**, registered on the
   `admin` guard. Never put admin pages inside the user Inertia app.
5. **Each module registers itself** via a service provider in `bootstrap/providers.php`
   (routes, migrations, explicit `Gate::policy` bindings).
6. **Public pages never require auth**; user pages require `auth` (+ `verified` where needed);
   admin pages are guarded by the separate `admin` guard. Never rely on hidden links for security.
7. **Visibility**: private uploads return **404** to anyone not allowed to see them, so their
   existence is not leaked.
8. **New module?** Create `app/Modules/<Name>/` with the same skeleton, add its provider, add a
   card to the StreamZone hub (`pages/Dashboard.vue`), a layout/pages for its user interface,
   and a Filament resource for its admin side.

## MovieNight request flow (current scaffold)

- **Public** `/` → landing page; `/register` → `/dashboard` (after email verification)
- **StreamZone hub** `/dashboard` → module cards → MovieNight
- **User interface**
    - `/movies` — catalog of public, ready movies (`MovieController@index`)
    - `/movies/upload` → `POST /movies` — personal upload → `StartPersonalMovieNight` action creates a
      private `Movie` + personal `WatchRoom` + host membership + invite link → redirect to room
    - `/movies/{slug}` → movie detail → `POST /movies/{slug}/rooms` — `OpenWatchRoom` action opens a
      party room for an official movie
    - `/rooms/{code}` — room page (player placeholder, members, invite link, host controls)
    - `PATCH /rooms/{code}/playback` — host-only playback state (`play`/`pause`/`seek`)
    - `POST /rooms/{code}/end` — host ends the session
    - `GET /invitations/{token}` — accept an invite → joins the room → redirect to room
- **Admin panel (Filament, `/admin`, `admin` guard)**
    - `/admin` — dashboard with `MovieNightStats` widget (movies, official, personal uploads, active rooms)
    - `/admin/movies` — list/search/filter all movies; create official movie (sets slug, `ready`, `public`,
      owner null); edit; delete
- `/admin/user-invitations` — invite a new **user** by email; the list shows a copyable `/invite/{token}`
  link. Opening it lets the person set a name + password, creates a regular account in `users`
  (already email-verified) and logs them in at `/dashboard`. Unused/expired invites can be deleted.
  Admin accounts are provisioned directly (seeded / `make:filament-user`), not invited.
- **Account** `/settings/profile` (profile + delete account), `/settings/security` (change password)

## Not in the scaffold yet

Real video playback and signed stream URLs, Reverb presence/playback broadcasts, ephemeral
cleanup job for personal uploads, friend invites + notifications, room chat, FFmpeg/HLS
transcoding, feature tests for MovieNight, deletion of stored files when an admin deletes a movie.
