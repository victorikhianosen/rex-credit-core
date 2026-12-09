# Test Playground UI — design (not yet implemented)

A permission-gated admin page, planned for rexcore, that discovers PHPUnit tests in
both rexcore and rexmobileapp and lets an admin click a button to run one and see the
result — auto-updating as new test files are added, no manual registration per test.

This doc captures the design so it isn't lost. **Nothing below is implemented yet.**

## Why this isn't "just shell out to phpunit from a web request"

The obvious first design — rexcore's page calls a new authenticated HTTP endpoint on
rexmobileapp that runs `vendor/bin/phpunit` via `Process`, and runs its own suite the
same way locally — was rejected mid-design. It adds a permanently-deployed,
internet-reachable, authenticated **remote-code-execution-shaped endpoint** to a
production app. Even behind auth, a leaked secret, a session hijack, or a logic bug
in the gate turns it into RCE on infrastructure that also serves real customer
traffic. This is a materially different risk class from the rest of the admin panel's
existing dangerous tools (e.g. the DB explorer, the business-day rollback), which are
all "run privileged logic against our own DB", not "execute an arbitrary shell command
whose target class name is only checked by an allowlist we wrote."

## The design: route execution through GitHub Actions

rexcore's page never executes a shell command itself. It only makes outbound,
server-side calls to the GitHub API — for **both** repos, rexcore's own tests included,
so no shell-exec-triggered-by-web-request capability is added to either app at all.

- **List tests** (read-only, no execution):
  `GET /repos/{owner}/{repo}/git/trees/{branch}?recursive=1`, filtered to
  `tests/**/*Test.php`. Cache ~10 minutes. A new test file appears as a new "Run"
  button on the next page load — no code change needed to register it.
- **Run**:
  `POST /repos/{owner}/{repo}/actions/workflows/run-tests.yml/dispatches` with an
  input like `filter=Tests\Feature\Pos\PosTransactionConsistencyTest`. The requested
  filter is validated against the just-fetched allowlist of known test class names
  before dispatch — never passed through as free-form input. The job runs entirely on
  GitHub's ephemeral runner, never touching rexcore's or rexmobileapp's own servers.
- **Status / result**: poll `GET /repos/{owner}/{repo}/actions/runs/{run_id}` for
  conclusion + duration. On completion, link out to the GitHub Actions run for full
  logs rather than reimplementing a log viewer.

The only new credential this needs is a fine-grained GitHub PAT — scoped to just these
two repos, `Actions: read/write` + `Contents: read`, with an expiry date — stored
server-side in rexcore's `.env` (e.g. `GITHUB_TEST_RUNNER_TOKEN`), never exposed to the
browser.

**Trade-off, accepted deliberately:** a run takes longer (~30–90s GitHub runner
cold-start vs. instant local exec). Acceptable for a "click and check results" admin
tool, not a hot dev loop.

**Known follow-up setup work:**
- rexcore's suite expects MySQL on `127.0.0.1:8889` / `banker4_phpunit` per its
  `phpunit.xml` — the new workflow needs a MySQL 8 service container mapped to port
  8889. rexmobileapp's `phpunit.xml` currently declares `sqlite`/`:memory:`, so no
  service container is needed there — **but see the note below, this config doesn't
  currently reflect how the suite is actually run.**
- Neither repo currently has a `.github/workflows` directory at all, despite
  rexmobileapp's own `CLAUDE.md` referencing a `deploy.yml` — that workflow appears to
  have been removed or renamed at some point. Restoring/creating it is a separate
  concern from this doc; the new `run-tests.yml` workflow this design needs would be
  net-new in both repos either way.

## Components (when this gets built)

- **Dedicated service**: `app/Services/TestRunner/GithubTestRunnerService.php` in
  rexcore — wraps the three GitHub API operations above behind a small interface. The
  controller stays thin and just calls this service. (Per standing preference: a new
  subsystem needing this shape of orchestration gets its own service, not a wrapper
  bolted onto an existing shared one.)
- **Permission gate**: a new migration seeding a `permissions` row — mirroring
  `2026_09_02_000003_seed_fraud_review_permissions.php`'s exact shape (data-only,
  `updateOrInsert` on `value`, not auto-granted to any role) — e.g.
  `value = 'dev_test_runner_access'`. Enforced with the existing
  `permission:dev_test_runner_access` middleware (`PermissionMiddleware`), the same
  mechanism every other admin-only screen uses. Whoever builds this attaches the
  permission to their own role after migrating, same manual step the fraud-review
  migration already documents.
- **Routes / controller / view**: mirrors the existing trigger-and-poll pattern at
  `SystemController::backupRollbackTables()` / `backupJobStatus()`
  (`SystemController.php:1003-1043`) and `rollback-business-day.blade.php` — plain
  Blade + vanilla JS `fetch`/`setInterval` polling, the established convention in this
  admin panel, just polling through to the GitHub API via the service instead of a
  local `Cache` key (GitHub is already the durable source of truth for run status, so
  there's no need to also mirror it into `Cache`).
  - `GET /admin/dev-tools/test-runner` — renders both repos' test lists as buttons.
  - `POST /admin/dev-tools/test-runner/run` — validates the filter, dispatches, returns
    the new `run_id`.
  - `GET /admin/dev-tools/test-runner/status?repo=&run_id=` — proxies the GitHub run
    status.
  - Add `throttle` middleware to the `run` route as cheap defense-in-depth against a
    compromised session spamming CI runs.

## Real gaps this investigation found in the existing POS test suite along the way

Not part of this feature, but discovered while writing the rexmobileapp POS
consistency tests this design was originally paired with, and worth fixing separately:

- **Company id=1 fixture collision.** `PosEndpointsTest.php` and `NfcDebitTest.php`
  both idempotently seed "the" company at id=1 with their own, different hardcoded
  `public_key`/`secret_key`. Whichever file's `setUp()` runs first against the shared
  `banker4` database wins; the other file's own documented credentials then silently
  stop working (`ValidateApiHeaders` returns "Invalid API credentials") until `banker4`
  is reset. Confirmed live. The new consistency test files route around this by using
  their own dedicated companies (keyed by `public_key`, not a fixed id), but the
  existing files still collide with each other.
- **`getToken()` helper is broken.** The shared convention
  (`(string) $response->json('data')`) assumes `GET /pos/get-identity` returns the
  bearer token as `data` directly. It actually returns it as `data.secret`
  (`PosService::authenticate()`, `PosService.php:87`) inside a larger identity object —
  `(string) $response->json('data')` on an array throws `ErrorException: Array to
  string conversion` the moment it's actually exercised. Neither repo has a
  `.github/workflows` CI setup, so nothing appears to have run this path end-to-end
  recently. `docs/pos.md` in this repo (rexcore) documents the same wrong assumption
  (`"data": "<TOKEN>"`), suggesting the doc and the test helper share the same stale
  premise.
