# PostgreSQL and test performance investigation

Date: 2026-12-19

## Scope and safeguards

This investigation preserved the existing worktree. Before the approved change, it contained 77 modified tracked files, 43 untracked files, and no staged files. Existing edits in `phpunit.xml`, `CatalogController.php`, and the role seeder were inspected and retained. The only existing file changed for this task was `phpunit.xml`, by adding an explicit debug setting for PHPUnit; no PostgreSQL configuration or data was changed.

The Laravel development server was not started, stopped, or restarted by this investigation. It remained available on port 8000; its observed listener PID changed from 83032 to 8708 during the session, without an action here to manage that process.

## PostgreSQL connection diagnosis

Environment observed:

- PHP CLI: 8.2.12 from XAMPP.
- PHP extensions: `pdo_pgsql`, `pgsql`, and PDO drivers for MySQL, PostgreSQL, and SQLite are available.
- PHP's `pdo_pgsql` reports libpq 11.4; the connected server reports PostgreSQL 18.4 on Windows.
- Laravel connects to PostgreSQL at `127.0.0.1:5432`, with no custom PDO options and no persistent PDO setting.
- PostgreSQL runs as Windows service `postgresql-x64-18`.
- `localhost` resolves to both `::1` and `127.0.0.1`; an actual connection via `localhost` used IPv6 `::1`. Both loopback addresses have SCRAM-SHA-256 host rules in `pg_hba.conf`.
- PostgreSQL SSL is off for this local connection. The test did not change authentication, TLS, or server logging settings.
- Successful connection and statement-duration logging are disabled. The PHP error log path configured by PHP did not exist. PostgreSQL logs contained historical fatal errors, but no evidence of recent authentication failures or connection errors; logs cannot explain successful connection latency with the current settings.

### Measurements

The following repeated measurements used five sequential fresh connections per client/host, each followed by a first `SELECT 1`, four reused queries, and connection close. The table gives median and observed min–max in milliseconds. “Open” includes TCP setup, PostgreSQL startup, and authentication; client-side timing cannot split those phases.

| Client / host | Open (includes auth) | First `SELECT 1` | Reused `SELECT 1` per query | Close |
|---|---:|---:|---:|---:|
| Direct PDO / `127.0.0.1` | 156.08 (107.29–172.27) | 0.781 (0.518–1.705) | 0.346 (0.338–0.452) | 0.110 (0.089–0.157) |
| Laravel DB / `127.0.0.1` | 168.44 (123.50–624.41) | 0.814 (0.735–1.819) | 0.447 (0.398–0.535) | 0.109 (0.106–0.128) |
| Direct PDO / `localhost` (IPv6) | 125.11 (107.98–352.94) | 0.655 (0.569–0.691) | 0.351 (0.333–0.389) | 0.091 (0.088–0.107) |
| Laravel DB / `localhost` (IPv6) | 201.58 (168.70–289.79) | 1.088 (0.739–4.025) | 0.685 (0.411–0.776) | 0.134 (0.118–0.155) |

Ten TCP-only handshakes had median latency of 0.967 ms for IPv4 and 0.955 ms for `localhost`/IPv6; each had a large outlier (1,968 ms and 232 ms respectively), while the other samples were mostly around 1 ms. Reused SQL execution is below 1 ms. These measurements make normal loopback TCP latency and query execution unlikely to explain the regular 100–200 ms fresh-connection cost.

The earlier cold first connection measured around 2.55 seconds. That cold outlier did not reproduce consistently and cannot be attributed from the available logs. Separate fresh-connection probes continued to show occasional high outliers. Direct PDO and Laravel medians are broadly similar, so Laravel's connection wrapper is not the main demonstrated cause.

**Conclusion:** fresh connection establishment, which includes authentication and PostgreSQL backend startup, accounts for most of the repeatable delay. The exact share due to SCRAM authentication versus server process/startup/scheduling remains unproven. PostgreSQL does not currently log successful connection phases or durations, and changing server logging/auth configuration is outside this safe diagnostic pass. No host change, auth weakening, TLS change, connection pooler, or server tuning is justified by these results.

## Test performance diagnosis

Test configuration uses SQLite `:memory:`, array cache and sessions, synchronous queue, and reduced bcrypt rounds. No database-driver switch or test/security bypass was used. The local application runtime had `APP_DEBUG=true`; `APP_DEBUG` was not previously explicitly set in `phpunit.xml`, so that value could affect exception rendering in tests.

The slow invalid-filter test triggers a 422 exception from `CatalogController` after validation. In debug mode, rendering an exception response can build a detailed error page and trace even though the feature test only asserts the status. The controlled full-suite run with `APP_DEBUG=false` and the isolated rerun provide evidence that this rendering path contributes substantially, but timings varied between runs.

| Measurement | Baseline | Debug disabled via process before XML change | Post-change repeat full profile |
|---|---:|---:|---:|
| Full suite | 369.55 s | 298.18 s | 101.98 s; another post-change run was 173.46 s |
| Invalid catalog filter, isolated | 44.89 s | 10.63 s | 0.51 s |
| Invalid catalog filter, full profile | — | 2.23 s | — |
| XLSX import, full profile | 29.01 s | 29.46 s | 0.65 s |
| XLSX import, isolated | — | 5.81 s | — |
| Store activation/suspension, full profile | 16.58 s | 27.22 s | 1.09 s |
| Store activation/suspension, isolated | — | 3.92 s | — |
| Custom role lifecycle, full profile | 15.70 s | 1.32 s | 1.07 s |

Each full-suite run passed 227 tests, skipped 7, and reported 1,151 assertions. The post-change target tests were also run together with inherited `APP_DEBUG=true`; PHPUnit forced its false setting and all four passed (29 assertions), taking 48.63 seconds in that run.

The XLSX test creates a one-row workbook in the test itself, then uploads and parses it. Direct writer/parser profiling varied substantially during first-use initialization: writer samples were 1,875.77, 23.12, and 29.02 ms; parser samples were 886.70, 147.12, and 24.20 ms. This points to library/autoloader/filesystem warm-up for that small fixture, not repeated row processing or SQL volume. The importer validates one row and performs a small number of existence queries; no evidence supports changing its business validation.

The large full-suite outliers for XLSX and store moderation did not reproduce when those tests were run individually or in the post-change repeat profile. There is not enough evidence to attribute that difference to a specific middleware, seeder, view cache, or test isolation mechanism. `RefreshDatabase` and the role seeder are used per test in these feature suites to preserve database isolation; globalizing seeded state would introduce isolation risk and was not attempted.

## Correction made and validation

Added `<env name="APP_DEBUG" value="false" force="true"/>` inside the PHPUnit-only `<php>` configuration in `phpunit.xml`. PHPUnit's `force` setting ensures an inherited developer `APP_DEBUG=true` does not override the test setting. This does not edit `.env`, Laravel's application configuration, or the running web-server process; local development and production debug settings are unaffected.

After making the XML setting, the four slow tests were run with an inherited `APP_DEBUG=true`; PHPUnit forced its configured `false` value and all four passed (29 assertions). A subsequent full run passed in 173.46 seconds, followed by a repeat in 101.98 seconds. Both full runs had 227 passed, 7 skipped, and 1,151 assertions; the repeat's slowest listed test was 1.21 seconds. The invalid-filter, XLSX, store activation/suspension, and custom-role tests took 0.51, 0.65, 1.09, and 1.07 seconds respectively in that repeat.

The objective of less than 240 seconds was met in both post-change full runs. However, the pre-change command-line `APP_DEBUG=false` full run took 298.18 seconds and the full-run timings vary markedly. Therefore the measured improvement from 298.18 seconds to 173.46/101.98 seconds cannot be attributed solely to the XML setting; machine/cache warm-up or other run-context effects remain likely contributors. The specific 422/debug-rendering hypothesis is supported by the invalid-filter timings but is not a complete explanation for full-suite variance. No test was removed, weakened, or skipped by this change.

## Files changed

- `phpunit.xml`: set debug mode to false, forced only for PHPUnit.
- `docs/POSTGRESQL_AND_TESTS_OPTIMIZATION.md`: record measurements, conclusions, limitations, and follow-up work.

## Risks and remaining work

- The objective was met in two consecutive post-change full runs, but large timing variation remains between runs. Keep monitoring the profile under representative, stable CI/local load rather than treating the fastest run as guaranteed.
- Investigate PHP/PHPUnit process-level overhead and full-suite resource contention before changing integration tests, database isolation, import parsing, or middleware.
- To distinguish PostgreSQL authentication from backend startup, collect server-side connection timing in a controlled local window with explicit approval; do not enable verbose logging or alter `pg_hba.conf` as an optimization.
- Compare PHP/libpq and PostgreSQL versions in a planned compatibility update, but do not attribute the current latency to their version difference without evidence.
- Only consider database indexes or finance aggregation changes after profiling with representative non-demo data; the current local database has only 16 products and no orders or financial ledger entries.
- No PostgreSQL data, schema, service settings, system configuration, or dependencies were changed. No commit or push was made.
