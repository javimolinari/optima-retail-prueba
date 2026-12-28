# 03 · Verification and later changes

> **What this file is.** Everything requested after the initial build, in order.
> Part 1 is the second brief, in its original words. Parts 2 to 9 were given as separate messages;
> the AI summarised them here afterwards, with the commits that implement each one.
> It continues [02-SPEC-INITIAL-BUILD.md](02-SPEC-INITIAL-BUILD.md). When two parts
> disagree, the later one applies.
>
> The brief in part 1 calls the results file `verification.md`. It is now
> [05-VERIFICATION.md](05-VERIFICATION.md).

---

## Part 1. Complete the stages, verify and audit

Commits `cde4021` to `c7d4b16`. Original text, with only its heading levels lowered:

Change of working mode. Do not stop for my approval between stages any more — run stages
(a) through (e) to completion. I still want quality gates, but you enforce them yourself
instead of asking me.

### Stage discipline

After each stage:
1. Run `php artisan migrate:fresh --seed`. It must succeed. If it fails, fix it before
   moving on.
2. Run `php artisan test`. It must pass from stage (e) onward; before that, the suite must
   at least not error.
3. Commit with a clear message describing that stage. Do not push — I will push myself.

### Adversarial verification — run this after stage (e)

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

### Security self-audit

Check and report on each: mass assignment protection; Blade output escaping everywhere
user input is rendered; CSRF on every form; no string concatenation or `DB::raw()` with
user input; `.env` absent from git and `.env.example` free of real credentials; foreign
key constraints actually present in the created schema; no secrets, tokens or absolute
local paths anywhere in the committed code.

### Deliverables of this run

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

---

## Part 2. Closing changes

Commits `f5949b9` and `1a4122c`.

- Move the input-sanitising fix, repeated in three form requests, into one base class. Not
  a trait. The "no extra files" rule is lifted for this case.
- Add 404 and 419 pages in Spanish, with the application's layout.
- Document three known limitations, each with its solution and why it was not built: no
  optimistic locking, log immutability enforced only by the application, no pagination.
- Gather the specifications and standards under `ai-process/`, with an index.
- Clarification: Exercise 2 is the database and data model, not status changes. Verify its
  seven points: migrations, foreign keys, indexes, centralised statuses, coherent
  transitions, critical changes logged, and transactions.

## Part 3. Laravel conventions

Commit `801e65d`.

- Facades: only those that carry context (Auth, Request, Session, Cookie) are banned inside
  services. `DB::transaction()` and `Log` are allowed.
- Pagination: the task specification outranks the conventions, so there is none.
- `Rule::enum()` checks that a status exists; `Rule::in()`, built from the enum at runtime,
  checks that the transition is allowed now.
- Enable `Model::preventLazyLoading()` outside production, then visit every page.

## Part 4. Stage 3: authentication, responsive layout and visual pass

Commits `8cdfe1c`, `95e4952` and `fc9c4c2`.

**Minimal session authentication.** An audit trail whose actor is a free-text field is not
an audit trail.

- Login and logout with Laravel's own authentication. No package, and no changes to the
  `users` table or the `User` model. Three seeded users, documented in the README.
- Every incident and comment route requires a session.
- The service reads the actor from the session. No form or request can supply it. Logs and
  comments keep the name as text, so that they survive a renamed or deleted user.
- Hashed passwords, rate-limited login, session regenerated on login and invalidated on
  logout, return to the intended URL, and one generic failure message.
- Two tests: guests are redirected to login, and a submitted actor name is ignored.
- Out of scope: registration, password reset, e-mail verification, profile editing, roles,
  permissions, remember-me, two-factor and API tokens.

**Responsive layout.** Find the cause before changing anything. One set of markup, restyled
by CSS in `public/css/app.css`. At 768px and below: no horizontal scrolling, cards instead
of a table, stacked filters, and targets at least 44px tall. Check at 375, 414, 768, 1024
and 1440px.

**Visual pass.** Presentation only, with Bootstrap and Bootstrap Icons from a CDN. Clear
hierarchy, status and priority badges that look different, empty states, hover and focus
states, history as a timeline, a small palette and type scale, and contrast of at least
4.5:1.

## Part 5. Grouped panels and status confirmation

Commit `f720381`.

- Outline each group of content on the list and detail pages.
- The quick filter gets its own panel. It was removed at one point and then restored,
  because Exercise 4 requires it. It must filter without reloading the page.
- Replace the status buttons with a selector, and the browser's `confirm()` with a modal
  that matches the application.

## Part 6. Diagnosis in raw SQL

Commits `ca70a5e` and `30a0fe2`. The second request corrected the first.

- Detections are raw SQL, so that the query in the README is literally the one that runs.
  Corrections still go through the models.
- They are framed as the negation of four invariants: every incident has a log (I1), its
  status equals its latest status log (I2), a resolved incident has its resolution logged
  (I3), and no two logs are identical (I4).
- I2 and I3 share one query, which looks only at the latest log. This also catches an
  incident resolved again after a reopening. They are still reported as two symptoms.
- The classification is done in PHP with the enum, using `tryFrom()`. A log is
  reconstructed only when the incident changed after its latest log and the step is legal.
  Anything else goes to manual review.
- The command never changes the status of an incident. It only adds marked logs, or deletes
  exact duplicates.
- The seeded mismatch becomes an illegal step, `open -> blocked`, to show what is
  deliberately not corrected.
- The README explains the policy, its reasons and the scope of the diagnosis.

The AI changed three details of the proposed queries, because the originals gave wrong
results. They are explained in [05-VERIFICATION.md](05-VERIFICATION.md).

## Part 7. Detail page and small screens

Commits `f35c368` to `37687eb`, on the branch `prueba-modal-estado`, which was opened so
that the experiment could be undone.

- The history fills a sidebar on the right, with a "Cambiar estado" button below it. The
  button opens a modal with the permitted statuses only, and saving asks for confirmation.
- Every group has a title band that sets it apart from its content.
- Below 992px, the detail page has a fixed bottom bar: back to the list, and arrows to the
  previous and next incident with a short transition. The arrows follow the order and the
  search of the list, and are disabled at each end.
- Below 992px, the header is one line: name, user icon and logout icon.
- Nothing in the modal may overflow the screen, so the statuses are shown as options
  instead of a drop-down list.

## Part 8. List page

Commits `07b7f31` to `6c94eb0`.

- Drop-down lists must not overflow the screen.
- `assigned_to` is chosen among the existing users instead of typed, and the server checks
  it. It can be left unassigned.
- All incidents sit inside a group called "Listado de incidencias".
- On small screens each card has a coloured header with its number and title, and a compact
  layout.
- Titles are no longer links. Each row has a "Ver" button; on small screens the header of
  the card is the button.
- Remove the note saying that times are in UTC. They are still stored and shown in UTC.

## Part 9. Review against the original test

The full text of the technical test was compared with the project, point by point.

- The README said that a gap in the middle of a trail was reported, but nothing detected
  it. A fifth invariant (I5) now does: each status log starts where the previous one ended.
- A gap is always left for manual review and never repaired, because nothing tells which
  steps are missing, who made them or when.
- The seeder adds one example, incident #19, and the README explains for each case how it
  is detected and how it is solved, or why it cannot be.
- The status is still changed on the detail page only, although the test asks for the action
  on the main screen. The author decided it: the list lacks the context to close an incident
  responsibly. The list button now says "Gestionar", and the README explains the decision
  under "Diferencias con el enunciado".
- The README no longer calls a missing log "the only coherent reading". It says that the
  transaction prevents these inconsistencies inside the application, so they come from
  changes made around it, and that a missing log is only the most likely cause.
- The README, the command and the detail page use the words of the test: "log" and
  "inconsistencia".
- `incidents.priority` gets its own index, because the composite one cannot serve a filter by
  priority alone.
- The log actions move to an enum, `IncidentLogAction`, as the statuses already were.
- `ai-process/README.md` is presented as the only file to read, since the test asks for a
  brief one. The rest are annexes.
