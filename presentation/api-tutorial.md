---
marp: true
theme: default
paginate: true
---

# Personal Finance API

## Endpoint tutorial
 
ASE 230 learning API · Stage 2: `http://localhost:8001` (Docker) or
`http://localhost:8000` (local Laravel)

Requests and responses use JSON. MySQL stores the finance data.

---

## Stage 2: Docker setup

From the repository root in Ubuntu/WSL2 or macOS, with Docker Engine,
Compose v2, OpenSSL, and Node.js (tested with `22.22.1`). Start Docker
and leave port `8001` free:

Start:

```bash
bash code/stage2/setup.sh
```

MySQL runs in a separate container without publishing port `3306`.

**Tests delete all Stage 2 Docker database data.** Use disposable data.

Test:

```bash
bash code/tests/javascript/run_stage2_tests.sh
```

The runner defaults to Docker on port `8001`; use `--local` to test the local
Laravel server on port `8000`.

Stop:

```bash
docker compose --env-file code/stage2/.env.docker \
  -f code/stage2/compose.yaml down
```

Stopping preserves the volume; adding `--volumes` deletes it.

---

## Stage 2: local setup

With PHP 8.4+ (`pdo_mysql`), Composer 2.8+, MySQL, `mysqladmin`, OpenSSL,
`unzip`, and Node.js, start MySQL, leave port `8000` free, and run from the
repository root:

Start:

```bash
bash code/conversion/run.sh
```

**Tests delete all local Stage 2 database data.** Use disposable data.

Test in another terminal:

```bash
bash code/tests/javascript/run_stage2_tests.sh --local
```

---

## Stage 2 API

Laravel 13 uses controllers, Eloquent, migrations, and Sanctum for the same
Stage 1 contract. Finance records are shared, not per-user. Routes have no
`/api` prefix.

Stage 2 uses separate databases and does not import Stage 1 data or tokens.
Keep generated `.env` and `.env.docker` credentials private.
See the [README](../README.md#stage-2-laravel-api) for setup details.

[Acceptance criteria](../plan/acceptance.md) ·
[Recorded results and comparison](./comparison.md)

---

## Authentication

Login is public. All finance endpoints require this header:

```http
Authorization: Bearer <token>
```

Local demo accounts only:

| Username | Password |
|---|---|
| `john` | `Secret123` |
| `admin` | `Admin123` |

Login returns a new token that expires after one hour; Sanctum stores its
hash. Missing, invalid, or expired tokens return `401`.

---

## `GET /`

**Authentication:** None  
**Input:** No body or query parameters.

**Output — `200`:** API information and an `endpoints` map of available methods
to descriptions.

```json
{
  "success": true,
  "message": "Simple Finance Management API",
  "endpoints": {
    "POST /login": "Get a bearer token"
  }
}
```

The map includes every supported finance route.

---

## `POST /login`

**Authentication:** None  
**Input:** JSON object with `username` and `password`.

```json
{"username":"john","password":"Secret123"}
```

**Output — `200`:** `message`, `token`, `user`, and `expires_in`.

```json
{"message":"Login successful","token":"<token>","user":"john","expires_in":3600}
```

Missing credentials return `400`; invalid credentials return `401`. Errors
have the form `{"error":"..."}`.

---

## `/budgets/current`

### `GET /budgets/current`

**Authentication:** Bearer token  
**Input:** No body or query parameters.

**Output — `200`:** `month` (`YYYY-MM`) and numeric `budget`. If not set, the
API returns the current month and a `3000` budget.

### `PUT /budgets/current`

**Authentication:** Bearer token  
**Input:** JSON object with `month` (`YYYY-MM`) and numeric `budget`.

**Output — `200`:** The saved `month` and `budget`.

---

## `/budgets/recurring-items`

### `GET /budgets/recurring-items`

**Authentication:** Bearer token  
**Input:** No body or query parameters.

**Output — `200`:** `{"items":[{"id":1,"name":"electric","amount":100}]}`

### `POST /budgets/recurring-items`

**Authentication:** Bearer token  
**Input:** JSON with a non-empty `name` and positive integer `amount`.

**Output — `201`:** `{"id":1}` for the created item.

---

## `DELETE /budgets/recurring-items/{id}`

**Authentication:** Bearer token  
**Input:** Numeric item ID in the path; no body.

**Output — `204`:** No response body.

Invalid IDs return `400`; an unknown item returns `404`.

---

## `/transactions`

### `GET /transactions`

**Authentication:** Bearer token  
**Input:** No body or query parameters.

**Output — `200`:** `{"transactions":[{"id":1,"month":"2026-01","name":"gas","amount":40.87}]}`

### `POST /transactions`

**Authentication:** Bearer token  
**Input:** JSON with `month` (`YYYY-MM`), non-empty `name`, and non-negative
numeric `amount`.

**Output — `201`:** `{"id":1}` for the created transaction.

---

## `DELETE /transactions/{id}`

**Authentication:** Bearer token  
**Input:** Numeric transaction ID in the path; no body.

**Output — `204`:** No response body.

An unknown transaction returns `404`.

---

## `GET /reports/monthly-spending?month=YYYY-MM`

**Authentication:** Bearer token  
**Input:** Required `month` query parameter in `YYYY-MM` format; no body.

**Output — `200`:** Month totals and remaining balance. The budget is `0` if
the current budget is for another month; recurring items apply every month.

```json
{
  "month":"2026-01",
  "budgeted":3000,
  "recurring_items_total":100,
  "transactions_total":40.87,
  "balance":2859.13
}
```

Invalid or missing month returns `400`.

---

## Method and error responses

Validation errors return `400`, authentication errors `401`, and unknown
resources `404`. Successful deletes return `204` with no body. A wrong method
returns `405` with an `Allow` header.

---

## Request/response examples

```bash
curl -i -X POST http://localhost:8001/transactions \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"month":"2026-01","name":"gas","amount":40.87}'
```

**Success:** `201 Created` · `{"id":1}` (the assigned ID varies).

**Failed request:**

```bash
curl -i -X POST http://localhost:8001/transactions \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"month":"2026-01","name":"gas","amount":-1}'
```

**Failure:** `400 Bad Request` · `{"error":"amount cannot be negative"}`
