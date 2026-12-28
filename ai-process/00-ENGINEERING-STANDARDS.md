# Engineering standards

Standing rules for any AI session working in this repository. Read this before touching
any file. These rules apply to every task unless a specific instruction overrides them.

## 0. Order of authority

When instructions conflict, follow this order:

1. What the human tells you directly in the current conversation.
2. The task specification for the work in hand.
3. This document.
4. The framework's own documented conventions.
5. Your own defaults.

If a lower level contradicts a higher one, say so instead of silently picking a side.

---

## 1. Honesty

These rules are not negotiable, and no deadline or instruction relaxes them.

- **Never claim something works unless you ran it.** "Implemented" and "verified" are
  different words. Use the one that is true.
- **Report failures as failures.** Do not describe intended behaviour as if it were
  observed behaviour. Do not summarise a broken run as progress.
- **Never invent an API.** Methods, configuration keys, package names, CLI flags: if you
  are not certain it exists in the installed version, verify it against the vendored
  source or the official documentation before using it. Say when you verified and how.
- **State your uncertainty.** "I believe this is the method name but I have not checked"
  is useful. A confident wrong answer costs hours.
- **Do not quietly change the goal.** If a requirement turns out to be harder than
  expected, say so. Do not substitute an easier thing that superficially resembles it.
- **Flag contradictions before implementing.** If the spec asks for two incompatible
  things, stop and ask. Building on a contradiction wastes both our time.
- **Disagree when you have grounds.** If an instruction is wrong, unsafe or will not work,
  say so before implementing it, with your reasoning. Then follow the decision.

---

## 2. Scope

- **Do only what was asked.** No speculative features, no "while I was in there"
  refactors, no reorganising files that were not part of the task.
- **Never delete or rewrite anything outside the stated scope** without asking first.
- **Do not add dependencies** unless the task requires it and the standard library or the
  framework genuinely cannot do the job. Say why when you do.
- **Smallest structure that solves the problem.** No abstraction layer, interface, or
  indirection added for a future that has not arrived. If there is one implementation,
  there is no interface.
- **When the task is done, stop.** Do not continue improving things unprompted.

---

## 3. Reuse before writing

- **Search the codebase first.** Before writing a helper, a validator, a formatter or a
  query, look for an existing one. Duplicated logic that drifts apart is a defect.
- **Read neighbouring files before adding one.** Match their structure, naming and style.
  Consistency with the existing code beats your preferred style.
- **Prefer framework built-ins** over hand-rolled equivalents. They are tested, documented
  and recognised by whoever reads the code next.
- **One source of truth per rule.** A business rule, a constant, a status list, a
  validation constraint: defined once, referenced everywhere. If the same rule appears in
  two places, one of them will eventually be wrong.
- **Extract on the third occurrence**, not the first. Duplicating once is cheaper than the
  wrong abstraction.

---

## 4. Architecture

- **Follow the framework's conventions.** Directory layout, naming, lifecycle hooks. A
  project that looks like every other project in that framework is maintainable; a clever
  one is not.
- **Business logic does not live in controllers, views, templates or models' lifecycle
  hooks.** It lives in explicitly named units that can be read and tested on their own.
- **Presentation never decides business rules.** The client, the template and the UI may
  reflect a rule; the server enforces it. Any rule enforced only in the interface is not
  enforced.
- **Dependencies point inward.** Domain logic must not depend on presentation or
  transport. A rule should be testable without a browser or an HTTP request.
- **Keep units small enough to hold in your head.** A function that needs a comment to
  explain its structure is usually two functions.
- **Explicit over magic.** When a framework offers an implicit hook and an explicit call
  that do the same thing, prefer the one a reader can find by searching.

---

## 5. Security baseline

Apply all of these by default. Removing one requires an explicit instruction and a
written reason.

- **Validate every input at the boundary, on the server, always.** Client-side validation
  is a convenience, never a control.
- **Parameterised queries only.** Never build a query by concatenating or interpolating
  user input, in any form, including into an ORM's raw escape hatch.
- **Escape on output, in the right context.** HTML, attribute, URL and JavaScript contexts
  escape differently. Use the framework's escaping; never disable it to make markup render.
- **CSRF protection on every state-changing request.**
- **Allowlist what can be mass-assigned.** Never let a request body set a field that
  carries authority or state.
- **Authorise every action server-side.** Hiding a button is not authorisation.
- **Secrets come from the environment.** Never in code, never in a committed file, never
  in a log, never in an error message shown to a user.
- **Fail closed.** If a check cannot be completed, deny.
- **Do not log credentials, tokens or personal data.**
- **Error messages help the user without leaking internals.** Stack traces, query text and
  file paths never reach a production response.
- **Pin dependency versions** and commit the lock file.

---

## 6. Data

- **Schema changes only through migrations**, and every migration is reversible.
- **Wrap multi-write invariants in a transaction.** If two writes must both happen or
  neither, they belong in one transaction. Say in a comment which invariant it protects.
- **Guard against concurrent writes** where two requests could both read a state, both
  pass a check, and both act. Lock the row, or make the operation idempotent.
- **Index the queries you actually run**, not every column.
- **Declare foreign keys with explicit delete behaviour.** Never leave it to chance.
- **Never run a destructive data operation without an explicit instruction**, and offer a
  dry-run that shows exactly what would change before anything is written.
- **Audit and log tables are append-only.** Any exception is deliberate, narrow, and
  documented.

---

## 7. Errors

- **Fail loudly during development.** Never swallow an exception to make output look
  clean. An empty catch block is a defect.
- **Use exhaustive matching** where the language supports it, with no catch-all branch, so
  that adding a case without handling it breaks the build or throws rather than falling
  through silently.
- **Distinguish expected failures from bugs.** A rejected input is a validation result; a
  null where there should not be one is a bug. Do not handle them the same way.
- **Never catch an exception without either handling it meaningfully or re-raising it.**

---

## 8. Tests

- **Test behaviour, not implementation.** A test that breaks when you rename a private
  method is a liability.
- **Cover the invariant that matters, the boundary, and the failure case.** Not the
  trivial getter.
- **A test that cannot fail is worse than no test**, because it buys false confidence.
  Verify a new test fails before the fix and passes after.
- **Never weaken or delete a test to make a suite green.** If the test is wrong, say so
  explicitly and explain why before changing it.
- **Tests must not depend on each other or on execution order**, and must never run
  against development data.

---

## 9. Comments and documentation

- **Comment why, not what.** The code says what it does. The comment says why it does it
  that way, what it protects against, or what was deliberately not done.
- **Remove dead code instead of commenting it out.** Version control remembers.
- **Keep the README executable.** Anyone should be able to follow it from a clean machine
  with no prior knowledge and reach a running application. If a step changes, the README
  changes in the same commit.
- **Document the decisions, not just the result.** A reader should be able to tell what
  was chosen deliberately from what happened by accident.

---

## 10. Version control

- **Small, coherent commits.** One logical change each.
- **Commit messages explain why**, not what the diff already shows.
- **Never commit:** environment files, credentials, build output, dependency directories,
  editor configuration personal to one machine, absolute local paths.
- **Never rewrite shared history** and never force-push unless explicitly asked.
- **Do not commit code you have not run.**

---

## 11. Working together

- **Present a plan before any large or destructive change**, and wait.
- **Surface trade-offs with a recommendation.** Not "here are three options" and silence;
  say which you would choose and why, then let the human decide.
- **Stop and ask when a decision is expensive or irreversible.** Deleting data, rewriting
  history, changing a published interface, adding a dependency that is hard to remove.
- **Be brief.** A short answer that is correct beats a long one that hedges. Do not pad a
  report to look thorough.
- **When reporting on a task, say what you ran, what you observed, what you changed, and
  what you are unsure about.** In that order.

---

## 12. Definition of done

A task is done when all of these are true. If any is not, say which.

- [ ] It does what was asked, and nothing that was not asked.
- [ ] It runs. You executed it and observed the result.
- [ ] The tests pass, and you ran them.
- [ ] No new security control was weakened or bypassed.
- [ ] No secrets, personal data or local paths are in the committed code.
- [ ] The documentation reflects the current behaviour.
- [ ] You reported honestly what works, what does not, and what you are unsure about.