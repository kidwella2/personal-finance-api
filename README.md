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

## Repository layout

- `code/stage1/api/` contains the PHP API, its runtime files, and setup instructions.
- `code/stage1/nginx.conf` configures NGINX for Stage 1.
- `code/stage2/` contains the Laravel Stage 2 scaffold.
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
