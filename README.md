# Freelance Client & Invoice Tracker

A web app for a freelancer to keep clients, their projects, and the invoices on those projects in
one place, and to see at a glance how many clients they have and how much money is overdue.

Team: Ramadan Osama Swedik (front end), Omar Elkaleh, Mohamed Eltabouli.

## What it does

|     | Requirement                                                                                          |
| --- | ---------------------------------------------------------------------------------------------------- |
| FR1 | Log in before seeing anything                                                                        |
| FR2 | Clients: create, view, edit, delete                                                                  |
| FR3 | Projects, each linked to a client, status Active or Completed                                        |
| FR4 | Invoices, each linked to a project, with amount and due date, status Draft, Pending, Paid or Overdue |
| FR5 | Dashboard: total clients and total overdue sum                                                       |
| FR6 | Export an invoice as a PDF                                                                           |
| FR7 | Every night at 00:00, pending invoices past their due date become Overdue                            |
| FR8 | Nightly database backup, and abandoned drafts are purged                                             |

Non-functional: pages load in under 2 s (NFR1), Bcrypt passwords and session timeout (NFR2),
nightly backups (NFR3), works from 320px phones to desktops (NFR4), foreign keys with cascade
delete and fixed status values (NFR5).

**Money:** the app is Libyan, so invoices are in Libyan dinars (LYD) by default, shown with 3 decimals.
An invoice can be in USD instead, for clients outside Libya, shown with 2 decimals. A USD invoice also
shows its LYD value at the parallel-market rate, and the dashboard's overdue sum is in LYD. The rate is
fetched once a day, kept in the database, and can be overridden by hand.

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
