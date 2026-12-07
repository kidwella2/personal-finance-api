# Stage 1 to Stage 2 setup

From the repository root in Ubuntu/WSL or macOS, run:

```bash
bash code/conversion/run.sh
```

The launcher adapts the ASE 230 Module 2 Lesson 5 `run1-5.sh` workflow. It
creates a Laravel project when needed, copies the prepared finance API from
`code/conversion/finance-api/`, installs the locked Composer dependencies,
configures MySQL, applies migrations and seeders, and lists the routes.
It then starts Laravel on port `8000`. Unlike the course example, Stage 2 uses
its **own** `finance_stage2` database and account; it does not share Stage 1's
`finance_db` or copy its records.

The script needs PHP 8.4+ with `pdo_mysql`, Composer, MySQL, `mysqladmin`,
OpenSSL, and `unzip`. MySQL must already be running. On Linux/WSL it may
prompt for `sudo` to create the database and account; on macOS set
`MYSQL_ROOT_PASSWORD` if the MySQL root account requires a password. It
generates a random local database password and writes it to Stage 2's
untracked `.env`. Never commit `.env` or its backup.

For safety, setup:

- Never resets or drops either stage's database, and refuses to reuse an
  existing `finance_stage2` database or account without matching credentials
  from a previous successful setup.
- Saves an existing Stage 2 `.env` as `.env.backup` before reconfiguring it;
  it reuses an identical backup and refuses to overwrite a different one.
- Refuses to overwrite a Stage 2 source file that differs from its template.
  Reconcile changes deliberately before rerunning, and keep the template and
  Stage 2 files in sync when changing the finance application.
- Creates the app and runs Composer on the Linux filesystem before copying it
  to the project, avoiding Composer permission errors on a Windows mount.

If the generated app is removed but its Stage 2 database remains, recover
the previously generated database password from your protected backup and
provide it without putting it in your shell history:

```bash
read -rs -p "Existing Stage 2 database password: " STAGE2_DB_PASSWORD
echo
export STAGE2_DB_PASSWORD
bash code/conversion/prepare_stage2.sh
unset STAGE2_DB_PASSWORD
```

The script checks those credentials before reusing the database. Keep a
secure backup of the generated `.env`; the database password cannot be
recovered from the source template. On a shared machine, environment variables
may be visible to other processes running as your user. On a Windows-mounted
drive, protect `.env` and `.env.backup` using the Windows folder permissions;
WSL may not support changing Unix file permissions there.

The template is a **prewritten Laravel implementation**, not an automatic
PHP-to-Laravel translator. The original Stage 1 API, its database, and its
bearer tokens are not converted or copied.

The launcher sets up and runs the app. Run the shared acceptance tests as
described in the repository's root README. Each Stage 2 test run resets its
target Stage 2 database and deletes its data; never use the Stage 1
`reset_db.sh` or its test wrapper against Stage 2.

To verify the setup itself, run `bash code/conversion/tests/test_prepare_stage2.sh`.
It starts a private, disposable MySQL server with networking disabled, creates
two temporary Laravel apps, and checks regeneration, safe reruns, overwrite
protection, Stage 1 isolation, PHPUnit, and the shared acceptance tests. It
needs the MySQL server binary, Python 3, Node.js, and curl in addition to the
setup prerequisites, and may download Laravel dependencies.

For Docker, run `bash code/stage2/setup.sh` with Docker Engine and Compose v2.
This provisions a separate MySQL service and persistent named volume, then
migrates and seeds the database. It publishes the API on port `8001` without
publishing MySQL on host port `3306`. The generated `.env.docker` stores local
credentials and must not be committed. Use
`docker compose --env-file code/stage2/.env.docker -f code/stage2/compose.yaml down`
to stop without deleting data; adding `--volumes` deletes the database.
