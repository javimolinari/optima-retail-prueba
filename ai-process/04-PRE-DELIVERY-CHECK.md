# Pre-delivery check

Final pass before pushing. Run this in a **fresh session with no memory of building the
project**. The agent that wrote the code is the worst reviewer of it: it checks against
what it believed it was doing, not against what it did.

Rules for this pass:

- **Report evidence, not conclusions.** Paste the actual command output. "Verified, no
  secrets" without the command and its output is worth nothing.
- **Do not fix silently.** Report every finding first. Fix only what is explicitly
  approved, except for a committed secret, which is reported immediately and loudly.
- **A check you could not run is a finding**, not a pass. Say so.

Record every result in `ai-process/05-VERIFICATION.md`.

---

## 1. Secrets and what is actually committed

The working tree being clean is not enough. Git history is published too.

```bash
git ls-files | grep -E '(^|/)\.env$'          # must return nothing
git log --all --full-history -- .env          # must return nothing
git check-ignore -v .env                      # must return a rule
```

Scan tracked files for credentials and local paths:

```bash
git grep -nE "(password|passwd|secret|api[_-]?key|token|BEGIN (RSA|OPENSSH|PRIVATE))" -- \
  ':!vendor' ':!*.lock' ':!package-lock.json'
git grep -nE "(/home/|/Users/|C:\\\\Users)" -- ':!vendor' ':!*.lock'
```

Every hit must be either a placeholder, a seeded test credential documented as such, or a
false positive. Say which, one by one.

Also confirm:

- `.env.example` contains no real value for any credential.
- No editor or tool configuration carrying a saved connection password is tracked
  (`.vscode/settings.json`, `.idea/`, database client config).
- No dependency directory, build output or archive is tracked.

**If a real secret is found in history, stop and report it before anything else.** Removing
it from the working tree does not remove it from a published repository; it must be
rotated.

## 2. Dependencies

```bash
composer audit            # known vulnerabilities in the locked versions
git ls-files composer.lock   # the lock file must be tracked
```

Confirm every dependency added during the project is actually used. An unused dependency is
attack surface and a maintenance cost for nothing.

## 3. Leftovers from development

```bash
grep -rnE "\b(dd|dump|var_dump|print_r|ray)\s*\(" app routes resources public database
grep -rn "console\.log" public resources
grep -rnE "\b(TODO|FIXME|XXX|HACK)\b" app routes resources database
```

Debug statements must be zero. Any remaining TODO must be deliberate and explained in the
report; otherwise remove it.

Also look for commented-out blocks of code. Version control remembers; the file should not.

## 4. Application security

**Authorisation and CSRF**

```bash
php artisan route:list
```

Go route by route. Every route that changes state must carry CSRF protection, and every
route that requires a session must carry the auth middleware. Report the list with a
verdict per route, not a summary.

**Output escaping**

```bash
grep -rn '{!!' resources/views
```

Every unescaped output needs a written justification. Prefer zero.

**Raw SQL**

```bash
grep -rnE "DB::raw|whereRaw|orderByRaw|havingRaw|selectRaw|DB::statement|DB::unprepared" app database
```

For each hit, confirm no user input reaches it unparameterised. Raw SQL with fixed text is
fine; raw SQL built by concatenation is not.

**Mass assignment**

Confirm no model uses an empty guard list, and that no column carrying state or authority
is mass-assignable. Name the columns you checked.

**Configuration**

- `APP_DEBUG` is false in `.env.example`, unless that file is only meant for local use. That
  is the case here: it goes with `APP_ENV=local`, so `true` is expected.
- Authentication endpoints are rate-limited.
- No stack trace, query text or file path can reach a user-facing response.

## 5. Data integrity

- Foreign keys exist in the created schema, with explicit delete behaviour. Verify against
  the live database, not the migration source.
- Indexes exist for the queries the application actually runs.
- Every multi-write invariant is inside a transaction, and no exception is swallowed
  inside one. Grep for `catch` blocks within transaction closures specifically.

## 6. Does it actually run — the fresh clone test

The single highest-value check. Most READMEs fail it.

```bash
cd /tmp && rm -rf delivery-check
git clone <path-to-repo> delivery-check && cd delivery-check
```

Now follow the README **literally**, typing only what it says, in the order it says.
Do not use knowledge from the project directory. If a step is missing, ambiguous, or
assumes something not stated, that is a finding.

Report how far you got and exactly where it broke, if it broke.

Then, inside the clone:

```bash
php artisan test
php artisan migrate:fresh --seed
```

## 7. Documentation matches reality

- Every command in the README was executed and worked, in the clone.
- Any SQL reproduced in the README is byte-identical to the SQL that runs in the code.
  Diff them, do not eyeball them.
- Documented credentials actually log in.
- Every claim the README makes about behaviour is true of the code. Check the claims that
  are easy to get wrong: what is corrected automatically and what is not, what is logged,
  what is deliberately out of scope.

This section catches the most damaging class of defect in a delivery: documentation that
promises something the code does not do. A reviewer who finds one stops trusting all of it.

## 8. Repository hygiene

- The delivery branch is merged into the default branch and pushed.
- No work-in-progress commit at the tip.
- Commit messages describe why, and contain no typos in the project or framework name.
- `.gitignore` covers environment files, dependencies, build output and local tooling.

---

## Report format

For each section: the commands run, their actual output or a faithful summary, and a
verdict of **pass**, **finding**, or **could not run**. Then, at the end:

1. Anything that must be fixed before delivery, in order of severity.
2. Anything worth fixing but not blocking.
3. Anything you could not verify, and why.
4. Your honest answer to: if you were reviewing this as a stranger, what would you
   criticise first?

That last question is the point of the whole pass. Answer it properly.