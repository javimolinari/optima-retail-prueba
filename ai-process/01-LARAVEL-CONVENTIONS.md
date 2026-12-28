# Laravel and PHP conventions

**Stack version: Laravel 13, PHP 8.4, MySQL 8.4. Written 2026-12.**

Concrete rules for this stack. They complement `00-ENGINEERING-STANDARDS.md`, which holds the
language-independent rules and takes precedence where the two overlap.

Every rule here exists because there is more than one defensible option, or because
getting it wrong causes a real failure. Rules that merely restate framework defaults are
deliberately absent.

**Before relying on any version-specific API named here, verify it against the installed
framework** (`vendor/laravel/framework/`). This file is a statement of intent, not a
substitute for checking. If a rule here is wrong for the installed version, say so rather
than following it.

**Exceptions in this project.** Two rules below were overridden by later instructions, which
are recorded in [03-SPEC-VERIFICATION-AND-CHANGES.md](03-SPEC-VERIFICATION-AND-CHANGES.md),
part 3:

- Services: only the facades that carry context (Auth, Request, Session, Cookie) are banned.
  `DB::transaction()` and `Log` are allowed.
- Performance: the list is not paginated, because the task specification rules it out.

---

## PHP language

- `declare(strict_types=1);` at the top of every file. No exceptions.
- Type every parameter, return value and property. `mixed` requires a written reason.
- Use `match` over `switch`. No `default` branch when matching over an enum: a missing case
  must throw, not fall through.
- Use constructor property promotion and `readonly` for value objects and service
  dependencies.
- Use the null-safe operator `?->` rather than nested null checks.
- Never use `@` to suppress errors. Never use `extract()`, `eval()` or variable variables.
- Prefer early returns over nested conditionals. Guard clauses first, happy path last.
- Format with Pint before committing. Do not hand-align code against the formatter.

## Validation

- Validation lives in `FormRequest` classes, one per write action. Do not call
  `$request->validate()` inside a controller for anything beyond a single trivial field.
- Use `$request->validated()` to get data. **Never** pass `$request->all()` to a model.
- Validate enum-backed fields with `Rule::enum(...)`, not a hand-written `in:` list that
  will drift from the enum.
- Business rules that depend on current state (is this transition legal?) belong in the
  FormRequest too, so the user gets a field error instead of an exception.
- Custom messages and attribute names go in the FormRequest, not in translation files,
  unless the project is actually multilingual.
- Route parameters are user input. Validate or bind them; never trust them.

## Eloquent

- Declare an allowlist of mass-assignable fields. **Never** `$guarded = []`.
- Any column that carries state or authority (status, role, owner, flags) is **not**
  mass-assignable. It changes only through an explicit service method.
- Define casts in the `casts()` method (Laravel 11+), not the legacy `$casts` property.
- Cast finite-domain columns to backed enums. The enum, not the database string, is the
  type the rest of the code sees.
- Use route model binding instead of `find($id)` plus a manual 404.
- Eager-load with `with()` whenever a relation is used in a loop. Use `withCount()` for
  counts and `latestOfMany()` / `oldestOfMany()` for "the most recent related row".
- Enable `Model::preventLazyLoading(! app()->isProduction());` in `AppServiceProvider::boot()`
  so an N+1 throws in development instead of shipping silently.
- Reusable filters are query scopes on the model, not `if` chains in controllers.
- Never interpolate user input into `DB::raw()`, `whereRaw()`, `orderByRaw()` or
  `selectRaw()`. If raw SQL is unavoidable, pass bindings as the second argument.
- Escape `%` and `_` in user input used in a `LIKE` clause, or the search behaves oddly on
  perfectly normal input.
- Iterate large result sets with `chunkById()` or `lazyById()`. Never `all()` on a table
  that grows.
- Do not put query logic in the model's lifecycle hooks. Prefer explicit calls a reader can
  find by searching.

## Transactions and concurrency

- Use the closure form, `DB::transaction(function () { ... })`. It rolls back
  automatically on exception. Do not hand-roll `beginTransaction`/`commit`/`rollBack`
  unless you genuinely need partial control, and say why.
- Every invariant spanning more than one write goes in one transaction. Add a comment
  naming the invariant being protected.
- Where a request reads a state, checks it and then writes, re-read the row inside the
  transaction with `lockForUpdate()`. The check must happen after the lock, not before it.
  Without this, two concurrent requests both pass the check.
- Never perform an HTTP call, send mail, or do anything non-transactional inside a
  transaction. Dispatch it after commit (`->afterCommit()`, or `$afterCommit = true` on the
  job or listener).
- Keep transactions short. Do not wrap a whole controller action in one.

## Migrations

- One concern per migration. Every migration has a working `down()`.
- Declare foreign keys explicitly with the delete behaviour spelled out:
  `foreignId('x_id')->constrained()->cascadeOnDelete()` or `->restrictOnDelete()`. Never
  leave the behaviour implicit.
- Index the columns you actually filter and sort on. In a composite index, the column order
  must match how the query filters. Do not index every column.
- Give every string column an explicit length. The default is rarely the right one.
- Use `utf8mb4` and InnoDB. InnoDB is required: without it there are no transactions and no
  foreign keys.
- An audit or log table has `created_at` only. Set `const UPDATED_AT = null;` on its model.
  Do not use `#[WithoutTimestamps]`, which removes both.
- Never edit a migration that has already run anywhere but your own machine. Add a new one.
- Seeders are for data, migrations are for schema. Do not mix them.

## Enums

- Any column with a finite set of values is a backed string enum, never a loose string and
  never a database `ENUM` type.
- The enum holds its own labels, its own display classes and its own transition rules. It
  is the single source of truth; nothing else may encode those rules.
- Expose intent-revealing methods (`canTransitionTo()`, `isReopening()`) rather than making
  callers compare cases themselves.

## Controllers and routes

- Controllers validate, delegate and respond. No business logic, no query building beyond
  calling a scope.
- Prefer resource controllers and resource routes. Name every route and reference routes by
  name, never by hardcoded path.
- Follow Post/Redirect/Get: a successful write redirects with a flash message, it does not
  render directly.
- Use form method spoofing (`@method('PATCH')`) rather than routing writes through POST
  with an action parameter.
- Catch domain exceptions at the controller boundary and turn them into user-facing errors.
  An uncaught domain exception reaching the user as a 500 is a defect.

## Blade and output

- Always `{{ }}`. Use `{!! !!}` only with a comment explaining why the content is trusted
  and where it was sanitised.
- `@csrf` in every form that writes. No exceptions.
- Extract repeated markup into Blade components. A view that repeats the same block three
  times is a missing component.
- No business rules in templates. A template may reflect a rule, never decide it.
- Build URLs with `route()` or `url()`. Never concatenate strings.
- Read the application name and any configurable text from `config()`, never hardcoded.

## Configuration and environment

- **Never call `env()` outside a file in `config/`.** It returns `null` once configuration
  is cached, and the failure appears only in production. Read values through `config()`.
- Every new configuration value gets an entry in a `config/` file with a sensible default,
  and a line in `.env.example` with no real credential.
- `APP_DEBUG=false` anywhere that is not a local machine.
- Secrets never appear in code, in a committed file, in a log line or in an error response.

## Services

- Business logic lives in explicitly named classes under `app/Services/`, injected through
  the constructor.
- A service method does one thing and has a name that says what it is. `handle()` and
  `execute()` say nothing.
- Services throw domain exceptions (`DomainException` or a narrow subclass) for broken
  invariants. They do not return `false` or `null` to signal failure.
- Do not use facades inside a service. Inject what you need, so the service can be read and
  tested in isolation.

## Errors

- Never catch `\Throwable` or `\Exception` broadly to keep output tidy. Catch the specific
  exception you can actually handle.
- An empty catch block is a defect, always.
- Use `abort(404)` and `abort(403)` for HTTP semantics rather than returning a hand-built
  response.
- Log with context (`Log::warning('...', ['incident_id' => $id])`), never with
  string concatenation, and never with credentials or personal data in the payload.

## Artisan commands

- Scaffold with `php artisan make:...` so class names, namespaces and locations are right.
- A command that writes data offers `--dry-run`, and the dry run writes nothing at all.
- Report results with `$this->table()` and `$this->info()`/`$this->warn()`, not `echo`.
- Return `Command::SUCCESS` or `Command::FAILURE` explicitly. The exit code matters.

## Testing

- Feature tests for HTTP behaviour, unit tests for pure logic. Do not unit-test a
  controller.
- Use `RefreshDatabase` against a **separate** test database, configured in `phpunit.xml`.
  A test run must never touch development data.
- Build fixtures with factories, not hand-written inserts.
- Assert the invariant, not the implementation: that the log row exists and holds the right
  old and new values, not that a particular method was called.
- Verify a new test fails before the fix and passes after. A test that cannot fail is
  worse than no test.

## Performance

- The default assumption is that any relation accessed in a loop is an N+1 until eager
  loading proves otherwise.
- Paginate anything that can grow. An unpaginated index is a defect waiting for data.
- Do not cache to hide a bad query. Fix the query first.
- `config:cache` and `route:cache` must keep working. That is what the `env()` rule above
  protects.