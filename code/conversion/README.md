# Stage 1 to Stage 2 conversion setup

Run these scripts from Ubuntu on WSL (or another supported Linux shell) at the
repository root:

```bash
bash code/conversion/prepare_stage2.sh
```

The scripts are adapted from the ASE 230 Module 2 Laravel installation and API
examples (`run1-2.sh`, `run1-3.sh`, and `run1-5.sh`). They create a fresh
Laravel 13 app at `code/stage2/`, install the API/Sanctum support,
and generate its application key. The full setup runs Composer in WSL's Linux
filesystem and copies the completed app into the project, avoiding permission
errors on a Windows-mounted drive. The scripts intentionally refuse to
overwrite an existing app. The shell needs PHP 8.4+, Composer, and `unzip`.
The creation scripts require `code/stage2/` not to exist; for an existing app,
run `bash code/conversion/01_prepare_laravel_api.sh` instead.

The course examples also use `composer create-project` and `install:api`,
which generate Laravel's standard structure and dependencies. Most files under
`vendor/` are installed packages, ignored by Git and reproducible with
`composer install`; they are not converted Stage 1 code.

These are setup/conversion-start scripts, not an automatic PHP-to-Laravel
translator. Stage 1 handlers need to be reimplemented as Laravel routes,
controllers, models, and migrations; copying the ASE student API files would
replace project-specific application files. The scripts do not create or
migrate a database, copy credentials, or change Stage 1.

## Keep shared

- The API contract and acceptance assertions, including endpoint paths,
  response shapes, status codes, validation, and authentication expectations.
- The acceptance test suite in `code/tests/`. Run it against each stage with
  separate base URLs and result files.
- The local MySQL server may be shared as infrastructure, but not a database
  or database account.

## Keep separate

- Stage 1 code and NGINX configuration stay in `code/stage1/`; retain its
  `finance_db`, `ase230` account, and port `8080`.
- Stage 2 code belongs in `code/stage2/`; use a separate database
  (for example, `finance_stage2`), a dedicated account, local `.env`, and port
  `8000`. Keep `.env` and credentials out of version control.
- Stage 2 schema, migrations, seeders, Sanctum tokens, and runtime state must
  not be shared with Stage 1. Do not run Stage 1 reset/setup scripts against
  Stage 2 or Stage 2 migrations against `finance_db`.

## Database conversion limitation

No database/data migration is performed yet. Stage 1 uses a custom
`api_tokens` table and username-keyed users, while the Laravel API setup uses
Sanctum's token schema. Existing bearer tokens should not be migrated; Stage 2
should issue its own tokens. Finance records can be migrated later into the
separate Stage 2 schema after its Laravel migrations and field mappings are
agreed. Stage 1's database remains the baseline and is left untouched.
