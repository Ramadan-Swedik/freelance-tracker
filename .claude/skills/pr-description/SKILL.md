---
name: pr-description
description: Write or review a pull request title and description in this repo's shape (title, What, Why, How I checked it, Test plan). Use whenever someone asks to write, draft, fix or review a PR description or title, "describe this change", "write the PR", "open a PR for this", or pastes a PR body asking if it is good. Always use it before running `gh pr create` or `gh pr edit --body`.
---

# PR description

Every pull request in this repo has the same shape, so a reviewer can trust it in two minutes.
CI refuses a pull request whose body is missing one of the four sections.

## 1. Gather facts first, never invent them

```bash
git log --oneline development..HEAD          # the commits (use main..HEAD for a release PR)
git diff --stat development...HEAD           # files and size
git diff development...HEAD                  # the change itself
```

Read the linked issue or the request for the "what" and "why". **"How I checked it" lists only
checks that actually happened**: run them, or ask. If something was not checked, write
"Not checked: ..." rather than leave it out or pretend.

## 2. Size check before writing

One pull request, one change. If the diff mixes a fix, a feature and a refactor, or passes about 300
changed lines without a reason, say so and propose how to split it.

## 3. Title: says the change

What the user sees, in their words, lowercase like a sentence. No type prefix.

| Bad            | Good                                                              |
| -------------- | ----------------------------------------------------------------- |
| fix bug        | fix overdue invoices still counted after they are paid            |
| update clients | let the freelancer search clients by name, email or phone         |
| refactor       | move money formatting into one helper (nothing changes on screen) |

## 4. Body: four sections, in this order

```markdown
## What

Bug: what the user saw, and the exact steps to see it yourself.
Feature: what the user can now do, and where to find it.

## Why

A reason a reviewer can judge: the cause of the bug in one line, or who asked for the feature and
which requirement it covers (FR1 to FR8, NFR1 to NFR5). Then what changed, naming the file or function.

## How I checked it

What I actually did, with numbers and results: pages opened, widths (320px and desktop),
values tried, tests added, screenshots for anything on screen.

- [ ] lint, types and tests are green (the commit hook ran, no --no-verify)
- [ ] no console.log, no commented-out code, nothing half-finished

## Test plan

Numbered steps someone else can repeat on their machine, each with the result they should see.

1. ...
2. ...
```

"How I checked it" is what **you** did. "Test plan" is what **the reviewer** can do to see it
for themselves. Never leave a section empty: write "None" with a reason (a docs-only change has
no screen to test, so its test plan is "read the rendered file on GitHub").

## 5. Habits that make a PR easy to trust

- **Exact steps.** "Invoices, New invoice, amount 1000, due date yesterday", not "it breaks sometimes".
- **Proof in numbers.** "14 clients, page loads in 0.6 s", "3 overdue invoices add up to 1,250.625 LYD".
- **Own side effects.** "Heads up: the dashboard total now excludes drafts." Put it under Why.
- **Leave work explicitly.** "The Arabic labels are a placeholder; left for a later PR."

## 6. Example

```markdown
# show the total overdue sum on the dashboard

## What

The dashboard now shows the total of every overdue invoice, in LYD with 3 decimals, next to the client count.
Paid, pending and draft invoices are not counted.

## Why

FR5 asks for exactly two metrics on the home screen, and this is the second one (UC3).
The sum comes from `DashboardController` as `overdueSum`; the page formats it with `formatMoney()` in
`resources/js/lib/money.ts`, like every other amount.

## How I checked it

Seeded 3 overdue invoices (1,000.000, 250.500 and 0.125) and 1 paid invoice (500.000).
The dashboard showed 1,250.625 د.ل and loaded in 0.4 s. Checked at 320px and 1440px, in Chrome.

- [x] lint, types and tests are green (the commit hook ran, no --no-verify)
- [x] no console.log, no commented-out code, nothing half-finished

## Test plan

1. `php artisan migrate:fresh --seed`, then `composer dev`, and log in as the first seeded freelancer.
2. Open the dashboard. Total overdue shows 1,250.625 د.ل.
3. Mark one overdue invoice as Paid, then reload the dashboard. The total drops by that invoice's amount.
```

## 7. Review mode

When asked to review a PR description (pasted, or `gh pr view <n> --json title,body`), return a table:
the title and each of the four sections, marked present / weak / missing, with a one-line fix for
each weak or missing one. Then offer the rewritten body.

## 8. Output and safety

- Plain short sentences. No em dashes. No marketing words ("robust", "seamless").
- Print the title and body for the person first.
- Run `gh pr create` or `gh pr edit` only when asked. Pass the body with `--body-file` (a temp file),
  not inline, so backticks and quotes survive.
- Feature branches open their PR into `development`. Only a release PR goes from `development` into `main`.
