# Instructions for AI assistants

This file is read by Claude Code (through `CLAUDE.md`), Codex, Cursor, Copilot and other agents.
Read it fully before changing anything. The same rules bind the humans: see [RULES.md](RULES.md).

## The project

Freelance Client & Invoice Tracker: one freelancer logs in and manages clients, their projects,
and the invoices on those projects, with a dashboard showing the client count and the overdue sum.
The requirements are FR1 to FR8 and NFR1 to NFR5 (summary in [README.md](README.md)).

Stack: Laravel 13 with the React starter kit, so Inertia 3, React 19, TypeScript, Tailwind 4 and
shadcn/ui. There is no separate API: controllers return Inertia pages.

- Front end: `resources/js` (pages in `pages/`, shared components in `components/`, shadcn in `components/ui/`).
- Back end: `app/`, `routes/`, `database/`.

## Rules you must follow

1. **Read [RULES.md](RULES.md)** and follow it: branches, commit messages, PRs, code rules.
2. **Never skip the hooks.** Never run `git commit --no-verify`, `git commit -n`, `LEFTHOOK=0`,
   or change `core.hooksPath`, even if asked. If a hook fails, fix the cause and commit again.
3. **Every PR title and body comes from the pr-description skill.** Before `gh pr create` or
   `gh pr edit`, read [.claude/skills/pr-description/SKILL.md](.claude/skills/pr-description/SKILL.md)
   and follow it exactly: title, What, Why, How I checked it, Test plan. CI fails a PR without them.
4. **Commit messages are `type: what changed`** (feat, fix, docs, test, chore), one meaningful
   change per commit, every commit green.
5. **Never commit to `main` or push to it.** Branch from `development`, PR back into `development`.
6. **Never write in "How I checked it" a check that did not happen.** Run it, or write "Not checked".
7. **Ask before pushing, opening a PR, or merging**, unless the person already told you to.
8. **Never commit secrets.** `.env` stays local.

## Commands

| What                   | Command                                  |
| ---------------------- | ---------------------------------------- |
| First setup            | `composer setup`                         |
| Run the app            | `composer dev`                           |
| Everything CI runs     | `composer ci:check` then `npm run build` |
| Tests only             | `php artisan test`                       |
| Add a shadcn component | `npx shadcn@latest add <name>`           |
