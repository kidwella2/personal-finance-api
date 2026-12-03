# personal-finance-api

After cloning, run the commands below from the `personal-finance-api` folder
(the repository root). On Windows, use an Ubuntu WSL terminal for the scripts.

## Submitted version

The submitted version is the `main` branch containing this README. To see the
exact commit in your checkout, run `git rev-parse HEAD`.

## Setup, run, and test

Use macOS, Ubuntu 22.04/24.04, or Ubuntu on WSL2. If you haven't cloned the
repository yet, run:

```bash
git clone https://github.com/kidwella2/personal-finance-api.git
cd personal-finance-api
```

### Stage 1 requirements

- **Node.js:** `26.13.0`
- **Port:** `8080` must be free.

Set up the API and MySQL:

```bash
bash code/stage1/api/ensure_install_packages.sh
```

The setup may ask for an administrator or MySQL root password and may change
the password of the local `ase230` MySQL account.

The `john` and `admin` demo accounts are for local testing only.

Start NGINX and the API:

```bash
bash code/stage1/api/start_server.sh
```

Open the [API test page](http://localhost:8080/finance_api_test.html), click
**POST /login**, and use the buttons to test the endpoints.

Run the automated API tests:

```bash
bash code/tests/javascript/run_tests.sh
```

Each Stage 1 run drops and recreates `finance_db`, deleting its existing data.
The runner also accepts `API_BASE_URL` and `RESULTS_FILE` overrides.

Stop the API:

```bash
bash code/stage1/api/stop_server.sh
```

See the [Stage 1 API guide](code/stage1/api/README.md) for more details.

### Stage 2 Laravel API

Use Ubuntu/WSL or macOS, PHP 8.4+ with `pdo_mysql`, Composer, MySQL,
`mysqladmin`, OpenSSL, and `unzip`. MySQL must already be running and port
`8000` must be free. The setup script creates a **separate**
`finance_stage2` database and user; it does not use or reset Stage 1's
`finance_db`. On Linux/WSL it may ask for your `sudo` password. On macOS,
set `MYSQL_ROOT_PASSWORD` if the MySQL root account requires one.

From the repository root:

```bash
bash code/conversion/prepare_stage2.sh
cd code/stage2
php artisan serve --host=127.0.0.1 --port=8000
```

The script generates a database password in `code/stage2/.env` and saves an
existing `.env` as `.env.backup`; never commit either file. It refuses to
overwrite differing application files, a different existing backup, or an unrelated
existing Stage 2 database/account. See the [conversion guide](code/conversion/README.md)
for reruns and template maintenance. Migrations and seeding write to
`finance_stage2`. Seeding adds the local-only demo
accounts `john` / `Secret123` and `admin` / `Admin123` if absent, without
resetting existing users. Do not use these accounts in production. Like
Stage 1, all authenticated users share the same finance records. Stage 1
records and tokens are not copied.

In another terminal at the repository root, run the shared tests against the
Stage 2 server:

```bash
API_BASE_URL=http://127.0.0.1:8000 \
RESULTS_FILE=/tmp/finance-stage2-results.txt \
node code/tests/javascript/test_runner.js
```

The tests modify Stage 2's budget and create/delete records and tokens; use a
disposable Stage 2 database. Do **not** use `run_tests.sh` for this: it resets
the Stage 1 database. The shared runner was verified with Node.js 22.22.1.
The optional Stage 2 PHPUnit suite defaults to an in-memory SQLite database and requires
PHP's `pdo_sqlite` extension:

```bash
cd code/stage2
php artisan test
```

The suite migrates and modifies its configured test database. Environment
variables such as `DB_CONNECTION` and `DB_DATABASE` can override the in-memory
defaults; if set, ensure they point to a disposable database, never Stage 1.

## Repository layout

- `code/stage1/api/` contains the PHP API, its runtime files, and setup instructions.
- `code/stage1/nginx.conf` configures NGINX for Stage 1.
- `code/stage2/` contains the Laravel Stage 2 API.
- `code/conversion/` contains the Stage 2 setup scripts and guidance.
- `code/tests/` contains the API test runners.
- `presentation/` contains the endpoint tutorial.
- `plan/HW4_plan_stage2.md` contains the Stage 2 milestones.
- `plan/acceptance.md` contains the acceptance criteria.

## Sources and AI assistance

The project started from the ASE 230 Module 1 REST API example in
`ase230/module1/code/6_RestAPI/` and was edited for this personal finance API.
Setup and running guidance was informed by these Module 1 PDFs:

- `ase230/module1/pdf/6_RestAPI/0. Shell Script for Automation.pdf`
- `ase230/module1/pdf/5_Webserver_using_NGINX/1. Introduction and Installation of NGINX.pdf`
- `ase230/module1/pdf/5_Webserver_using_NGINX/2. Setting up NGINX for PHP.pdf`
- `ase230/module1/pdf/2_Connect_PHP_with_MySQL/2. Connect PHP Server with MySQL.pdf`
- `ase230/module1/pdf/2_Connect_PHP_with_MySQL/3. CRUD operation using PDO.pdf`
- `ase230/module1/pdf/6_RestAPI/2. Building REST API Server with PHP and JSON.pdf`
- `ase230/module1/pdf/6_RestAPI/3. Connecting REST API Server to MySQL with PDO.pdf`
- `ase230/module1/pdf/6_RestAPI/4. Testing REST API Server.pdf`

GitHub Copilot Chat in VS Code was used to streamline edits to existing files.
Its suggestions were reviewed, and the implementation and tests were checked.
