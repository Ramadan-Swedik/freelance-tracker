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
- **Proof in numbers.** "14 clients, page loads in 0.6 s", "a 1000 USD invoice shows 11,540.000 LYD at 11.54".
- **Own side effects.** "Heads up: the dashboard total now excludes drafts." Put it under Why.
- **Leave work explicitly.** "The Arabic labels are a placeholder; left for a later PR."

## 6. Example

```markdown
# show the LYD value of USD invoices at the parallel rate

## What

Every USD invoice now shows its LYD value under the USD price, at the latest parallel-market rate.
Open Invoices to see it; the rate and its date are in the page header.

## Why

Clients abroad are billed in USD, but the freelancer counts money in LYD at the parallel rate, not the official one.
`formatMoney()` in `resources/js/lib/money.ts` now takes a rate; the page gets the rate from
`ExchangeRateController` as a prop. LYD shows 3 decimals, USD 2.

## How I checked it

Seeded 3 USD invoices (1000, 250.5, 0) and 1 LYD invoice (500.250) with the rate at 11.54.
The USD ones showed 11,540.000, 2,890.770 and 0.000 LYD; the LYD one showed 500.250 LYD and no conversion. Checked at 320px and 1440px, in Chrome.

- [x] lint, types and tests are green (the commit hook ran, no --no-verify)
- [x] no console.log, no commented-out code, nothing half-finished

## Test plan

1. `php artisan migrate:fresh --seed`, then `composer dev`, and log in as the seeded user.
2. Open Invoices. The first invoice shows 1,000.00 USD and 11,540.000 LYD.
3. Shrink the window to 320px. Both amounts stay on screen without a sideways scroll.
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
