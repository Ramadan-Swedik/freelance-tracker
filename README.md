# Freelance Client & Invoice Tracker

A web app for a freelancer to keep clients, their projects, and the invoices on those projects in
one place, and to see at a glance how many clients they have and how much money is overdue.

Team: Ramadan Osama Swedik (front end), Omar Elkaleh, Mohamed Eltabouli.

## What it does

|     | Requirement                                                                                                   |
| --- | ------------------------------------------------------------------------------------------------------------- |
| FR1 | Log in before seeing anything                                                                                 |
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
dinar has 1,000 dirhams. Billing clients abroad in USD is planned for after the core app works.

## Stack

| Layer     | Choice                                                                    |
| --------- | ------------------------------------------------------------------------- |
| Back end  | Laravel 13, PHP 8.4, MySQL                                                |
| Front end | React 19 + TypeScript, rendered through Inertia 3 (no separate API)       |
| UI        | Tailwind 4, shadcn/ui, lucide icons                                       |
| Build     | Vite+                                                                     |
| Checks    | PHPUnit, PHPStan, Pint, Vite+ check, TypeScript, lefthook, GitHub Actions |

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
