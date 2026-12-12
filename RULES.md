# Team rules

These apply to every person and every AI assistant working in this repo. Most of them are also
enforced by a hook or by CI, so breaking one fails a check instead of slipping through.

## 1. Branches

| Branch                                                     | What it is                                     | How code gets in                                                                                          |
| ---------------------------------------------------------- | ---------------------------------------------- | --------------------------------------------------------------------------------------------------------- |
| `main`                                                     | Production. What we demo and hand in.          | Only a release PR from `development`, with CI green. Nobody can push to it directly or bypass the checks. |
| `development`                                              | Where work comes together. The default branch. | A PR from a feature branch.                                                                               |
| `feat/...`, `fix/...`, `docs/...`, `chore/...`, `test/...` | One change each.                               | Branch from `development`, open the PR back into `development`.                                           |

```bash
git switch development && git pull
git switch -c feat/client-search
# ...work, commit...
git push -u origin feat/client-search
gh pr create --base development
```

## 2. Commits

One meaningful change per commit, and every commit leaves the checks green.
Never one big "add everything" commit: split it into steps someone can read and revert.

The message is `type: what changed`, lowercase, in the words of the person who will read the history:

| Type    | Use it for                                      | Example                                        |
| ------- | ----------------------------------------------- | ---------------------------------------------- |
| `feat`  | something new the user can see or do            | `feat: search clients by name, email or phone` |
| `fix`   | something that was broken for the user          | `fix: overdue sum counting paid invoices`      |
| `docs`  | README, RULES, comments, the PR skill           | `docs: explain the LYD rate fallback`          |
| `test`  | tests only                                      | `test: cover the invoice status enum`          |
| `chore` | nothing the user sees: config, CI, dependencies | `chore: run CI on pull requests into main`     |

The `commit-msg` hook refuses any other shape, and CI checks every commit in a PR again.

## 3. Hooks: never skip them

`composer setup` installs the lefthook hooks. On every commit they run, on the staged files only:
format and lint (Pint, Vite+ check), types (PHPStan, TypeScript) and the tests. They do not build;
the build runs in CI.

**Never use `git commit --no-verify` (or `-n`) and never ask an AI assistant to.** It skips every
check above. CI runs all of them again, so a skipped hook only moves the failure to the PR, where
it costs everyone more time. If a hook fails, fix the cause. The Claude Code settings in this repo
block `--no-verify` outright.

## 4. Pull requests

Every PR is written with the skill in [`.claude/skills/pr-description/SKILL.md`](.claude/skills/pr-description/SKILL.md).
Humans get the same shape from the PR template. CI fails a PR whose body is missing a section.

- **Title**: says the change, lowercase, no type prefix.
- **What**: what the user sees or can now do.
- **Why**: a reason a reviewer can judge (the bug's cause, or the requirement it covers).
- **How I checked it**: what you actually ran and saw, with numbers. Nothing invented.
- **Test plan**: numbered steps someone else can repeat, each with the result they should see.

A PR merges only when CI ("Checks" and "PR shape") is green.

## 5. Code

- **Proof before "done".** Lint, types and tests green, then open it in the browser the way a user
  would. A test that cannot fail proves nothing.
- **Reuse, never rebuild.** Use the shadcn/ui components in `resources/js/components/ui` and Laravel's
  own features before writing your own. Add a shadcn component with `npx shadcn@latest add <name>`.
- **One component per job.** One button, one table, one status badge, one money display, used
  everywhere. Change the shared one instead of styling a copy. Controls keep their size when their
  label or state changes.
- **Design lives in tokens.** No hex colours inside a component and no raw bracket values like
  `text-[17px]`: use the theme variables and Tailwind's scale (spacing in 4px steps).
- **Money goes through one helper.** Each invoice stores its amount in its own currency: LYD (the
  default, 3 decimals) or USD (for clients abroad, 2 decimals). A USD amount also shows its LYD value at
  the parallel-market rate. Amounts are never converted on save. Never format money by hand in a component.
- **Every list that loads has three states**: loading, empty, and error. Error text says what happened
  and gives one next step, never "Oops".
- **Semantic HTML and access.** One `h1` per page, every button and input named, usable with the
  keyboard alone, and nothing breaks at 320px wide (NFR4).
- **Page contract.** Each Inertia page has a TypeScript type for its props in `resources/js/types`.
  Front end and back end agree on it before either side codes the page.
- **Never commit secrets.** `.env` stays local; add new settings to `.env.example` with a fake value.
