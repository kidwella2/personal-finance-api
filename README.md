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

If startup reports `ERROR: NGINX failed to start.`, check whether another
service is using port `8080` and free the port before retrying.

Open the [API test page](http://localhost:8080/finance_api_test.html), click
**POST /login**, and use the buttons to test the endpoints.

Run the automated API tests:

```bash
bash code/tests/javascript/run_tests.sh
```

Each Stage 1 run drops and recreates `finance_db`, deleting its existing data.
When overriding `API_BASE_URL`, also set `RESULTS_FILE` to select the output.

Stop the API:

```bash
bash code/stage1/api/stop_server.sh
```

See the [Stage 1 API guide](code/stage1/api/README.md) for more details.

### Stage 2 Laravel API

#### Docker (preferred)

- **Docker:** Docker Engine and Compose v2. Start Docker Desktop first, if used.
- **Tools:** OpenSSL and Node.js (verified with `22.22.1`).
- **Port:** `8001` must be free.

Set up and start Stage 2 from Ubuntu/WSL or macOS:

```bash
bash code/stage2/setup.sh
```

Docker uses a separate MySQL volume. Do not commit the generated
`code/stage2/.env.docker` credentials.

Open the [Stage 2 API test page](http://localhost:8001/finance_api_test.html),
click **POST /login**, and use the buttons to test the endpoints. The page
changes Stage 2 data; use disposable data.

Run the automated API tests:

```bash
bash code/tests/javascript/run_stage2_tests.sh
```

The test runner defaults to Docker (port `8001`). Add `--local` to select the
local Laravel server on port `8000`.

Each run **deletes all Docker Stage 2 database data** and overwrites the
[Stage 2 results](code/tests/javascript/stage2_test_results.txt). Do not use
`run_tests.sh`: it resets the Stage 1 database.

Stop Docker without deleting its data:

```bash
docker compose --env-file code/stage2/.env.docker -f code/stage2/compose.yaml down
```

Adding `--volumes` deletes the Docker database.

#### Local Laravel

- **PHP:** 8.4+ with `pdo_mysql`, Composer 2.8+, MySQL, `mysqladmin`, OpenSSL, and `unzip`.
- **Node.js:** verified with `22.22.1`.
- **Port:** `8000` must be free.

Start MySQL, then set up and start Stage 2 from Ubuntu/WSL or macOS:

```bash
bash code/conversion/run.sh
```

Setup uses a separate `finance_stage2` database and may ask for a password.
Do not commit the generated `code/stage2/.env` or `.env.backup`. See the
[conversion guide](code/conversion/README.md) for setup details and recovery.

Open the [Stage 2 API test page](http://localhost:8000/finance_api_test.html)
to test endpoints against the local server. The page changes Stage 2 data.

Run the same tests against the local server from another terminal:

```bash
bash code/tests/javascript/run_stage2_tests.sh --local
```

Each run **deletes all local Stage 2 database data** and overwrites the saved
[local Stage 2 results](code/tests/javascript/stage2_local_test_results.txt).
Use only disposable data.

Both Stage 2 setups use the local-only demo accounts `john` / `Secret123` and
`admin` / `Admin123`. They do not copy Stage 1 records or tokens. Running
`test_runner.js` directly does not reset either database. See the
[endpoint tutorial](presentation/api-tutorial.md) for manual requests.

Recorded results: [Stage 1](code/tests/javascript/test_results.txt) and
[Stage 2 Docker](code/tests/javascript/stage2_test_results.txt) and
[Stage 2 local](code/tests/javascript/stage2_local_test_results.txt).

## Documentation site

The Hugo site uses the tutorial and comparison in `presentation/`. To build
it locally, install Hugo 0.154.5 or later and run `hugo --source presentation`.
The GitHub Actions workflow builds and publishes the site on pushes to `main`;
repository Settings > Pages must use **GitHub Actions** as the source. After
deployment, the site is available at https://kidwella2.github.io/personal-finance-api/.

## Repository layout

- `code/stage1/api/` contains the PHP API, its runtime files, and setup instructions.
- `code/stage1/nginx.conf` configures NGINX for Stage 1.
- `code/stage2/` contains the Laravel Stage 2 API.
- `code/conversion/` contains the Stage 2 setup scripts and guidance.
- `code/tests/` contains the API test runners.
- `presentation/` contains the endpoint tutorial.
- `presentation/comparison.md` compares the stages and links to test results.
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
The Hugo layouts and Pages workflow were adapted from
[hw5-docs](https://github.com/kidwella2/hw5-docs).
