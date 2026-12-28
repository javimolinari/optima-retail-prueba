# 02 · Initial build specification

> **What this file is.** The first brief given to the AI, kept word for word, followed by
> the amendments made when its plan was approved. It covers stages (a) to (e).
> The work continues in [03-SPEC-VERIFICATION-AND-CHANGES.md](03-SPEC-VERIFICATION-AND-CHANGES.md).
>
> **Parts of the brief that no longer describe the application:**
>
> | Section below | What replaced it (part of file 03) |
> | --- | --- |
> | Actor identity: "There is no authentication" | Session login; the actor is the signed-in user (part 4) |
> | Files to create: "Create nothing else" | Lifted for a base form request, error pages, login and a stylesheet (parts 2 and 4) |
> | Database: two indexes on `incidents` | A third one, on `priority` (part 9) |
> | Test: three cases, nothing more | Two authentication tests were added (part 4) |
> | Views: cards below the `md` breakpoint | Cards below `lg`, 992px, so that tablets get them too (part 4) |
> | Resolution policy: never correct a status mismatch | A missing last log is reconstructed when the step is legal (part 6) |
> | JavaScript: confirm only before resolving or blocking | Every status change is confirmed, in a modal (parts 5 and 7) |

---

## Original brief

# Project: "Panel operativo de incidencias" — Laravel technical test

## Environment (already set up — do not scaffold anything)

The Laravel 13 project already exists at /path/to/project, inside WSL
Debian 12. PHP 8.4 and Composer 2.11 are on the PATH. MySQL 8.4 runs in a Docker
container reachable at 127.0.0.1:3306; the .env is already configured and the default
Laravel migrations have run. Verify with `php artisan --version` and `php artisan db:show`
before you start. Do NOT create a new project and do NOT run PHP through Docker.

## Context

This is a technical test. The stated grading criteria are: sound data modelling,
traceability, transactions, validation, safe handling of data inconsistencies, and clear
technical judgement. A small, coherent, runnable solution is explicitly preferred over a
large incomplete one. Do not over-engineer.

## Hard constraints — do not deviate

- Blade templates only. NO Inertia, NO React, NO Livewire, NO Vue.
- NO Node, NO npm, NO Vite, NO build step of any kind.
- Bootstrap 5.3 loaded from CDN (pinned version, with SRI integrity hash) in the layout.
- Plain vanilla JavaScript in `public/js/incidents.js`. No frameworks, no bundler.
- `declare(strict_types=1);` at the top of every PHP file you create.
- Type-hint every parameter, return value and class property.
- NO Repository pattern, NO DTOs, NO Actions, NO Interfaces, NO Model Observers, and no
  custom traits. Laravel's own traits (HasFactory, RefreshDatabase) are of course fine.
  Business logic lives in plain service classes under `app/Services/`.
- All user-facing text in Spanish. All code identifiers, comments and docblocks in English.
- Do not modify `.env` (it holds my local credentials). Update `.env.example` instead.
- Add `docker-compose.yml` to `.gitignore`; it must not be part of the deliverable.
- Remove the skeleton's frontend build tooling: package.json, vite.config.js, .npmrc,
  resources/css, resources/js. Also remove the default welcome page and the example tests.
  Note the removal of Node tooling in the README.

## Domain model

Statuses: `open`, `in_review`, `blocked`, `resolved`.
Priorities: `low`, `medium`, `high`, `critical`.

Allowed transitions (complete graph — nothing else is permitted):

    open      -> in_review
    in_review -> blocked, resolved
    blocked   -> in_review, resolved
    resolved  -> open        (reopening only)

Rules:
- `open -> resolved` is forbidden: an incident must be triaged before being closed.
- Unblocking returns to `in_review`, never to `open`.
- `resolved -> open` is a reopening and MUST be logged with `action = 'reopened'`,
  not `action = 'status_changed'`.
- Self-transitions are forbidden.
- Creating an incident writes a log with `action = 'created'`, so every incident has a
  complete trail from its origin and "has no logs at all" is always an anomaly.

## Database

Three tables, InnoDB, utf8mb4:

`incidents` — id, title (string 160), description (text nullable), status (string 32,
default 'open'), priority (string 16), requester_name (string 120), assigned_to
(string 120 nullable), timestamps.
Indexes: composite on (status, priority), plus one on created_at.

`incident_logs` — id, incident_id (FK to incidents, cascade on delete), action (string 40),
old_value (string 32 nullable), new_value (string 32 nullable), user_name (string 120),
metadata (json nullable), created_at only (no updated_at — logs are immutable).
Index: composite on (incident_id, created_at).

`incident_comments` — id, incident_id (FK, cascade on delete), author_name (string 120),
body (text), timestamps.
Index on (incident_id, created_at).

## Files to create

app/Enums/IncidentStatus.php
app/Enums/IncidentPriority.php
app/Models/Incident.php
app/Models/IncidentLog.php
app/Models/IncidentComment.php
app/Http/Requests/StoreIncidentRequest.php
app/Http/Requests/UpdateIncidentStatusRequest.php
app/Http/Requests/StoreIncidentCommentRequest.php
app/Http/Controllers/IncidentController.php
app/Http/Controllers/IncidentCommentController.php
app/Services/IncidentStatusService.php
app/Services/IncidentConsistencyService.php
app/Console/Commands/DiagnoseIncidents.php
database/migrations/ (three migrations as specified above)
database/factories/IncidentFactory.php
database/seeders/InconsistentDataSeeder.php
resources/views/layouts/app.blade.php
resources/views/components/status-badge.blade.php
resources/views/components/priority-badge.blade.php
resources/views/incidents/index.blade.php
resources/views/incidents/show.blade.php
public/js/incidents.js
tests/Feature/IncidentStatusTransitionTest.php
ai-process/README.md
README.md (rewrite the default one entirely)

Also modify: routes/web.php, database/seeders/DatabaseSeeder.php, .env.example, .gitignore

Create nothing else. No extra directories, no extra abstraction layers.

## Behaviour

### Enums
`IncidentStatus` is a backed string enum and the SINGLE source of truth for the state
machine. It exposes: `label(): string` (Spanish), `allowedTransitions(): array<self>`,
`canTransitionTo(self $target): bool`, `isReopening(self $target): bool`, and
`badgeClass(): string` returning the Bootstrap contextual class. Use `match` with no
`default` branch so a missing case fails loudly. Models cast `status` and `priority`
to these enums.

### IncidentStatusService
Two public methods: one to create an incident, one to change its status.

Creating an incident wraps the insert and its `created` log in one `DB::transaction()`.

Changing status must, INSIDE a single `DB::transaction()` closure:
1. Re-fetch the incident with `lockForUpdate()` so two concurrent requests cannot both
   pass the check and produce contradictory logs.
2. Validate the transition with `canTransitionTo()`, throwing `\DomainException` if invalid.
   This check must happen inside the transaction, after the lock, not before it.
3. Update the status and insert the `incident_logs` row with old value, new value, actor
   name and timestamp.
4. Use `action = 'reopened'` when `isReopening()` is true, `'status_changed'` otherwise.
Keep it short and readable; this file is the centrepiece of the review.

### Validation
`UpdateIncidentStatusRequest` validates that the target is a valid enum case AND that the
transition is allowed from the incident's current status, so the user gets a clear
field-level error instead of an exception. The `DomainException` in the service is the
defensive last line for callers that bypass the form. Validation messages in Spanish.

### Actor identity
There is no authentication. The actor's name is entered once, stored in the session, and
prefilled on subsequent actions — do not ask for it again on every single action.

### Controllers
Thin. Validate, delegate to the service, redirect with a flash message. No business logic.
`IncidentController`: index (listing with filters), store, show, updateStatus.
`IncidentCommentController`: store only.
Use route model binding. Eager-load with `->with()` to avoid N+1 queries. Filtering by
status, priority and free text goes through Eloquent query scopes on the `Incident` model,
not inline conditionals in the controller.

### Views (Exercise 1)
Mobile-first and genuinely responsive; verify at 375px and 1440px.
- `layouts/app.blade.php`: Bootstrap CDN, header with app name and a one-line functional
  description, flash-message area, script tag for incidents.js.
- `index.blade.php`: per-status counter row, filter bar (status, priority, free text),
  incident list, and the "new incident" form. Below the `md` breakpoint the table must
  become stacked cards — not a horizontally scrolling table.
- `show.blade.php`: incident detail, full change history from `incident_logs` in reverse
  chronological order, comments, and the add-comment form.
- The two badge components take the enum as a prop. No status colour logic anywhere else.

### JavaScript (Exercise 4) — implement exactly these two
1. Client-side status filter that shows/hides rows without a page reload, keeping the
   per-status counters in sync.
2. A confirmation dialog before resolving or blocking an incident.
Keep the file small: clearly separated state, event handlers and DOM updates.

The server-side filters (Exercise 3) and this client-side instant filter must not look
like two competing filter systems. Make the relationship visible in the UI: the form
submits and filters server-side; the quick status chips filter instantly within the
already-returned result set. Label them so the distinction reads as deliberate. There is
no pagination; note in the README that the client-side filter would need revisiting if
pagination were added.

### Seeder (Exercise 5)
`InconsistentDataSeeder` creates around 15 coherent incidents with realistic Spanish
content and complete log trails, plus exactly these three deliberate inconsistencies,
each clearly commented in the code:
1. An incident with status `resolved` and no log recording the resolution.
2. An incident whose current status does not match the `new_value` of its most recent log.
3. A duplicated log: same action, old_value, new_value, user_name, metadata and timestamp
   twice for the same incident.

### Diagnosis (Exercise 5)
`IncidentConsistencyService` detects the inconsistencies and returns structured findings.
`DiagnoseIncidents` is the Artisan command `incidents:diagnose` with a `--dry-run` flag.
With `--dry-run` it reports what it WOULD change and writes nothing.

Precedence matters: an incident that is `resolved` with no resolution log ALSO mismatches
its last log. Report it only once, as a missing resolution — not twice.

Resolution policy:
- Duplicated logs: delete the redundant row, but ONLY when action, old_value, new_value,
  user_name, metadata and timestamp all match. Print every deleted row individually
  (incident id, log id, action, timestamp) — deleting from an audit table must leave its
  own trace in the console output. Explain in the README that this is the single,
  deliberate exception to log immutability.
- Status not matching the last log (genuine mismatch): DO NOT auto-correct. There is not
  enough information to know whether the status or the log is wrong. Flag for manual
  review and explain this reasoning in the output and the README.
- Resolved without a resolution log: reconstruct the missing log ONLY if the last recorded
  status allows a transition to `resolved` under the state machine. Otherwise flag for
  manual review. Any reconstructed log carries an explicit `metadata` marker showing it
  was written by the diagnosis tool, not by a user.

Output findings as a readable console table. Be conservative: the test explicitly rewards
prudence over automatic fixing.

### Test
Three focused cases only: a valid transition succeeds and writes its log; an invalid
transition is rejected; reopening writes `action = 'reopened'`. Nothing more.

## Documentation

`README.md` must let someone run this without guessing: required versions (PHP 8.4,
Composer 2.x, MySQL 8.x), install steps, the `CREATE DATABASE` statement, migrate and seed
commands, how to start the app, how to run the diagnosis, the three simulated
inconsistencies with the query used to detect each and why that query finds it, which ones
are deliberately not auto-corrected and why, and a "technical decisions" section covering:
the enum as single source of truth, why Blade over Inertia, why Bootstrap over Tailwind,
why no repository layer, why logs are immutable and what the one deletion exception is,
the row lock and the race condition it prevents, the no-pagination assumption, and the
removal of the Node tooling.

`ai-process/README.md`: tools used, summary of the main prompts, which parts were
AI-generated, what I changed or corrected manually, and errors found in the AI output.
Leave clearly marked placeholders where I need to fill in my own review notes.

## How to work

1. First, show me a plan: file-by-file, what each will contain, and any decision where you
   see a trade-off worth my input. Wait for my approval before writing anything.
2. Then implement in stages, stopping after each for review: (a) enums, migrations, models,
   factory; (b) service, requests, controllers, routes; (c) views and JavaScript;
   (d) seeder, diagnosis service and command; (e) test and documentation.
3. After each stage, run `php artisan migrate:fresh --seed` and report whether it succeeds.
4. Flag anything in these instructions you think is wrong before implementing it.

---

## Amendments made when the plan was approved

The plan was approved together with the six problems the AI had raised about the brief.
They are listed in [README.md](README.md). In addition:

- `phpunit.xml` and `composer.json` join the "also modify" list. The tests run on MySQL, in
  a database called `incidencias_testing`, which the README must document.
- Laravel Boost is not installed, although the skeleton's `CLAUDE.md` asks for it.
- The application name is not hardcoded: `APP_NAME` is set in `.env.example` and the layout
  reads it with `config('app.name')`. The local `.env` stays untouched.
- The README states the reopening rule. As approved then: a resolved incident is only
  reconstructed when it never had a resolution log. Part 6 of file 03 replaced this rule.
