# Contributing to StreamZone

Thanks for helping build StreamZone! This guide keeps us from stepping on each other's toes.

## 1. Set up

Follow [README.md](README.md#getting-started). You should be able to run the app and `composer test` before you start.

## 2. Get a task

- Small ideas / bugs: open an **issue** using the templates.
- Bigger features: discuss in the group chat or in an issue first so nobody duplicates work.
- GitHub Projects board is the source of truth for what's being worked on.

## 3. Branching

`main` is protected — **never push directly to it**; everything goes through a Pull Request.

Branch off the latest `main`:

```bash
git checkout main
git pull
git checkout -b feat/match-page
```

Naming:

| Prefix      | Use for                                           |
| ----------- | ------------------------------------------------- |
| `feat/`     | New feature (e.g. `feat/friend-requests`)         |
| `fix/`      | Bug fix (e.g. `fix/comment-order`)                |
| `chore/`    | Tooling, deps, config (e.g. `chore/upgrade-deps`) |
| `docs/`     | Documentation only                                |
| `refactor/` | Code cleanup without behaviour change             |

Keep branches short-lived and small — PRs above ~400 lines are hard to review.

## 4. Commits

Write short messages in the imperative mood:

```
feat: add friend request model and migration
fix: stop empty comments from being posted
```

A simple `type: summary` format (types: `feat`, `fix`, `chore`, `docs`, `refactor`, `test`) is enough — no need to be strict beyond that.

## 5. Before opening a PR

Run the full check suite and fix anything it flags:

```bash
composer test          # formatting, PHPStan, tests
npm run check:fix      # JS/TS/Vue lint + format
npm run types:check    # Vue/TypeScript types
```

Add or update tests for the behaviour you changed. Database changes must be new migrations — never edit an old migration that's already on `main`.

## 6. Pull requests

- Fill in the PR template (what, why, how to test).
- Keep one concern per PR.
- Ask **at least one teammate** to review; wait for approval before merging.
- Prefer **Squash and merge** to keep `main` history clean.
- Delete the branch after merging.

## 7. Code conventions

### Backend (Laravel)

- Follow existing Laravel conventions; controllers stay thin, move logic into actions/services/policies.
- Use Form Requests for validation, Policies for authorisation.
- Format with Pint (`composer lint`), keep PHPStan passing.
- Use Inertia pages (or API routes) under `routes/` — keep `routes/web.php` and `routes/settings.php` tidy.

### Frontend (Vue + TypeScript)

- Use `<script setup lang="ts">`.
- Pages live in `resources/js/pages/`, reusable pieces in `resources/js/components/`.
- Use existing UI components from `resources/js/components/ui/` before building new ones.
- Use Wayfinder-generated route helpers instead of hard-coded URLs where possible.
- Never put secrets in frontend code.

### Database

- PostgreSQL only — don't use SQLite/MySQL-specific features in app code.
- Name migrations descriptively (`create_matches_table`, `add_avatar_to_users_table`).
- Add foreign keys and indexes where they make sense.

## 8. Reporting bugs / security

- Bugs: open an issue with steps to reproduce.
- Security problems: tell the team privately in the group chat; don't open a public issue.
