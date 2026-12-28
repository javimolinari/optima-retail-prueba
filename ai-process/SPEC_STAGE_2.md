Change of working mode. Do not stop for my approval between stages any more — run stages
(a) through (e) to completion. I still want quality gates, but you enforce them yourself
instead of asking me.

## Stage discipline

After each stage:
1. Run `php artisan migrate:fresh --seed`. It must succeed. If it fails, fix it before
   moving on.
2. Run `php artisan test`. It must pass from stage (e) onward; before that, the suite must
   at least not error.
3. Commit with a clear message describing that stage. Do not push — I will push myself.

## Adversarial verification — run this after stage (e)

Do not just confirm the happy path. Actively try to break the application and report what
happened in each case. At minimum:

1. Send a POST for an invalid transition directly, bypassing the UI (e.g. resolved ->
   blocked). Expected: a clean validation error, never a 500.
2. Attempt mass assignment of `status` on incident creation. Expected: ignored, the
   incident is created as `open`.
3. Submit the creation form with: empty title; a title over 160 characters; an invalid
   priority value; a missing requester name. Expected: Spanish field-level errors, no
   exceptions.
4. Create an incident whose title is `<script>alert(1)</script>`. Expected: rendered as
   literal text, never executed. Confirm by viewing the page source.
5. Search for `50%` and for `_`. Expected: literal matches, not wildcard behaviour.
6. Submit a form without a CSRF token. Expected: 419, not a silent write.
7. Delete an incident row directly in the database. Expected: its logs and comments are
   removed by the foreign key cascade.
8. Run `php artisan incidents:diagnose --dry-run` twice in a row. Expected: identical
   output both times and zero rows written. Verify with row counts before and after.
9. Run `php artisan incidents:diagnose` for real, then `--dry-run` again. Expected: only
   the manual-review findings remain.
10. Simulate two concurrent status changes on the same incident. Expected: exactly one
    succeeds, the other gets a clean error, and exactly one log row is written.
11. Enable the query log on the index page with 15 incidents and on a detail page. Report
    the query count and confirm it does not grow with the number of rows (no N+1).

## Security self-audit

Check and report on each: mass assignment protection; Blade output escaping everywhere
user input is rendered; CSRF on every form; no string concatenation or `DB::raw()` with
user input; `.env` absent from git and `.env.example` free of real credentials; foreign
key constraints actually present in the created schema; no secrets, tokens or absolute
local paths anywhere in the committed code.

## Deliverables of this run

1. The complete working application, all five exercises satisfied.
2. `ai-process/verification.md` — the results of the adversarial verification and the
   security self-audit above, written as a record of what was tested and what was found,
   including anything you had to fix as a result. This belongs in ai-process because it
   documents how the AI output was checked.
3. A "Cómo probarlo" section in the README: concrete click-by-click steps for a reviewer
   to see each of the five exercises working, with the exact URLs and commands.
4. A final summary message to me listing: what you built, what you changed from the spec
   and why, anything you could not do, and anything you consider weak or worth a second
   look.

Report honestly. If something does not work, say so rather than describing the intended
behaviour. If a check in the adversarial list reveals a real defect, fix it and say what
it was.

Start now with the rest of stage (a) and keep going.