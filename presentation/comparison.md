# Stage 1 to Stage 2 Comparison

Stage 1 uses PHP/PDO and MySQL behind NGINX, with shell scripts for setup and
testing. Stage 2 implements the same API with Laravel routing and controllers,
Eloquent models, and Sanctum bearer tokens. Laravel provides routing, database
relationships, migrations, and token management instead of implementing those
pieces directly in Stage 1 PHP.

## Automation benefits and costs

The adapted `run.sh` installs locked dependencies, configures a separate
database, runs migrations and seeders, and starts Laravel. Alternatively,
`setup.sh` builds and starts Laravel and MySQL with Docker Compose. These
extend Stage 1's automation, making setup more repeatable and reducing
configuration differences. The shared test runner checks both versions.

The costs include framework and container complexity, dependency maintenance,
and build time and resources. Local Laravel requires PHP, Composer, and a
running MySQL server; Docker instead requires Docker Engine and Compose.
Both have other prerequisites, and the tests require Node.js.

## Remaining manual work

The script copies a prewritten Laravel implementation; it does not translate
Stage 1 code or data. Developers still maintain the application and template,
review failures, manage credentials and backups, and update documentation.
Each test wrapper resets its target database: use disposable data. See the
[setup and test instructions](../README.md#setup-run-and-test).

## Recorded acceptance results

| Version | Expected | Recorded actual | Evidence |
|---|---|---|---|
| Stage 1, NGINX on port 8080 | All tests pass | 30 passed, 0 failed | [Stage 1 results](../code/tests/javascript/test_results.txt) |
| Stage 2, Docker on port 8001 | All tests pass | 30 passed, 0 failed | [Stage 2 results](../code/tests/javascript/stage2_test_results.txt) |
| Stage 2, local Laravel on port 8000 | All tests pass | 30 passed, 0 failed | [Local Stage 2 results](../code/tests/javascript/stage2_local_test_results.txt) |

These saved results include authentication, CRUD, validation, reporting, and
method handling. Local and Docker runs save to separate files so that one
does not overwrite the other.
