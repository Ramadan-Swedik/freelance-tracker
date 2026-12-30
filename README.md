# Freelance Client & Invoice Tracker

A web app for a freelancer to keep clients, their projects, and the invoices on those projects in
one place, and to see at a glance how many clients they have and how much money is overdue.

Team: Ramadan Osama Swedik (front end), Omar Elkaleh (back end), Mohamed Eltabouli (documentation).

**Live demo:** https://freelance-iczd.onrender.com. Log in as `omar@example.com` / `password`, or
continue with your own Google or GitHub account. The demo data resets every time the server
restarts (see [Deployment](#deployment)).

## What it does

|     | Requirement                                                                                                   |
| --- | ------------------------------------------------------------------------------------------------------------- |
| FR1 | Log in before seeing anything (email and password, or Google or GitHub), with optional two-factor sign-in     |
| FR2 | Clients: create, view, edit, delete                                                                           |
| FR3 | Projects, each linked to a client, status Active or Completed                                                 |
| FR4 | Invoices, each linked to a project, with amount and due date, status Draft, Pending, Paid or Overdue          |
| FR5 | Dashboard: total clients and total overdue sum, plus active projects, invoices by status and what is due soon |
| FR6 | Export an invoice as a PDF                                                                                    |
| FR7 | Every night at 00:00, pending invoices past their due date become Overdue                                     |
| FR8 | Nightly database backup, and abandoned drafts are purged                                                      |

Non-functional: pages load in under 2 s (NFR1), Bcrypt passwords and session timeout (NFR2),
nightly backups (NFR3), works from 320px phones to desktops (NFR4), foreign keys with cascade
delete and fixed status values (NFR5).

**Money:** every amount is in Libyan dinars (LYD, د.ل), stored and shown with 3 decimals, because a
dinar has 1,000 dirhams.

**Not in this release (future features):** billing clients abroad in USD (issue #28) and a full
Arabic, right-to-left interface (issue #50). Arabic client names and the د.ل sign already display
correctly, on screen and in the PDF.

## Stack

| Layer     | Choice                                                                         |
| --------- | ------------------------------------------------------------------------------ |
| Back end  | Laravel 13, PHP 8.4, MySQL, Fortify (sign-in, 2FA), Socialite (Google, GitHub) |
| Front end | React 19 + TypeScript, rendered through Inertia 3 (no separate API)            |
| UI        | Tailwind 4, shadcn/ui, lucide icons                                            |
| Build     | Vite+                                                                          |
| Checks    | PHPUnit, PHPStan, Pint, Vite+ check, TypeScript, lefthook, GitHub Actions      |
| Hosting   | Docker image on Render's free plan, deployed from `main`                       |

## Getting started

You need PHP 8.4, Composer, Node 24 and MySQL (Laragon gives you PHP and MySQL on Windows).

```bash
git clone https://github.com/Ramadan-Swedik/freelance-tracker.git
cd freelance-tracker
cp .env.example .env          # then set DB_DATABASE, DB_USERNAME, DB_PASSWORD
composer setup                # installs everything, migrates, builds, and installs the git hooks
composer dev                  # runs the app at http://localhost:8000
```

## Demo data

Seed two demo freelancers with realistic clients, projects, and invoices in every status. **Warning:** `migrate:fresh` drops all tables and wipes all existing data in your local database before re-seeding.

```bash
php artisan migrate:fresh --seed
```

| Freelancer   | Email              | Password   |
| ------------ | ------------------ | ---------- |
| Omar Elkaleh | `omar@example.com` | `password` |
| Sara Benali  | `sara@example.com` | `password` |

## Sign in with Google or GitHub (optional)

The "Continue with Google" and "Continue with GitHub" buttons show only when that provider's keys
are set, so without them the app works with email and password alone. To turn one on:

1. Create an OAuth app: Google Cloud Console (APIs & Services, then Clients, type Web application)
   or GitHub (Settings, Developer settings, OAuth Apps).
2. Give it the callback address `<your site>/auth/google/callback` or `<your site>/auth/github/callback`,
   for example `http://localhost:8000/auth/github/callback` locally.
3. Put its keys in `.env` (locally) or in the host's environment settings, never in the code:

```dotenv
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GITHUB_CLIENT_ID=
GITHUB_CLIENT_SECRET=
```

A Google or GitHub sign-in needs a verified email on that account, and it never joins an
existing account that has a password: that person logs in with their password instead.

## Scheduled tasks

Run Laravel's task scheduler locally so nightly jobs execute automatically. Times are Libyan time. At `00:00` it marks past-due pending invoices as overdue and purges abandoned draft invoices older than 30 days; at `01:00` it backs up the database (`db:backup`):

```bash
php artisan schedule:work
```

To run scheduled maintenance commands on demand:

```bash
php artisan invoices:mark-overdue
php artisan invoices:purge-abandoned-drafts
php artisan db:backup
```

## Database backups

Nightly backups run automatically at `01:00` via `php artisan db:backup` and are stored in `storage/app/backups/` (git-ignored). The command automatically retains the 7 most recent backups and prunes older files.

To create a manual backup:

```bash
php artisan db:backup
```

To restore from a MySQL/MariaDB backup (set `DB_DUMP_BINARY` in `.env` if `mysqldump` is not on your `PATH`; on Windows with XAMPP it falls back to `C:\xampp\mysql\bin\mysqldump.exe`):

```bash
mysql -h 127.0.0.1 -P 3306 -u root -p freelance_tracker < storage/app/backups/backup-YYYY-MM-DD-HHMMSS.sql
```

On Windows with XAMPP (in Command Prompt):

```cmd
C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -p freelance_tracker < storage\app\backups\backup-YYYY-MM-DD-HHMMSS.sql
```

To restore from a SQLite backup:

```bash
cp storage/app/backups/backup-YYYY-MM-DD-HHMMSS.sqlite database/database.sqlite
```

## Deployment

The live demo runs the `Dockerfile` on [Render](https://render.com)'s free plan (Docker runtime,
branch `main`, Root Directory left empty). Every merge into `main` builds and deploys it again,
which takes about 10 minutes.

On start, `docker/start.sh` creates a SQLite database, migrates and seeds it, marks overdue
invoices, and serves the app. The free plan has no lasting disk, so **all data, including new
accounts, resets when the server restarts**, and it sleeps after 15 minutes without visitors
(the first visit after that takes about a minute).

Environment variables to set on Render:

| Variable                                   | Value                                                          |
| ------------------------------------------ | -------------------------------------------------------------- |
| `APP_KEY`                                  | from `php artisan key:generate --show` (starts `base64:`)      |
| `APP_URL`                                  | the site's address, e.g. `https://freelance-iczd.onrender.com` |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | optional, for Google sign-in                                   |
| `GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET` | optional, for GitHub sign-in                                   |

Render's "Generate" button makes a value in the wrong shape for `APP_KEY`; use the command above.

## Working on it

Read [RULES.md](RULES.md) before your first commit. In short:

1. Branch from `development`: `git switch -c feat/client-search`.
2. Commit small, as `type: what changed`. The hooks check format, lint, types and tests on every commit.
3. Open a PR into `development`, written with the [pr-description skill](.claude/skills/pr-description/SKILL.md).
4. It merges when CI is green. `development` goes to `main` (production) by a release PR.

| Command                               | What it does                                  |
| ------------------------------------- | --------------------------------------------- |
| `composer dev`                        | Laravel server, queue, logs and Vite together |
| `composer ci:check`                   | Everything CI checks, except the build        |
| `npm run build`                       | The production build                          |
| `php artisan test`                    | The test suite                                |
| `composer lint` / `npm run check:fix` | Fix formatting                                |

AI assistants read [AGENTS.md](AGENTS.md) (Claude Code reads it through `CLAUDE.md`).
