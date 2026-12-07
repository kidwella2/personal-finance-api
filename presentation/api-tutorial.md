---
marp: true
theme: default
paginate: true
---

# Personal Finance API

## Endpoint tutorial

ASE 230 learning API · `http://localhost:8080`

Requests and responses use JSON; MySQL stores the finance data.

---

## Stage 2 setup

For Docker (preferred), use Docker Engine, Compose v2, and OpenSSL:

```bash
bash code/stage2/setup.sh
```

It serves the API at `http://localhost:8001` using a separate MySQL volume,
without exposing MySQL on host port `3306`. Deleting the volume deletes its
database. Alternatively, with PHP 8.4+, Composer, and MySQL on Ubuntu/WSL or
macOS, run `bash code/conversion/run.sh` for the local API on port `8000`.
Local credentials are in the ignored `.env` or `.env.docker` files; do not
commit them. See the root README for acceptance test commands.
Demo accounts below are local-only. Acceptance tests change the budget and
create/delete records and tokens, so run them against disposable data.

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

Login returns a random token that expires after one hour (`expires_in` is in
seconds).
The API also accepts unauthenticated `OPTIONS` preflight requests with an empty
response.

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

Missing credentials return `400`; invalid credentials return `401`. Errors have
the form `{"error":"..."}`.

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

**Output — `200`:** Month totals and remaining balance.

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

## Request/response examples

```bash
curl -i -X POST http://localhost:8080/transactions \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"month":"2026-01","name":"gas","amount":40.87}'
```

**Success:** `201 Created` · `{"id":1}` (the assigned ID varies).

**Failed request:**

```bash
curl -i -X POST http://localhost:8080/transactions \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"month":"2026-01","name":"gas","amount":-1}'
```

**Failure:** `400 Bad Request` · `{"error":"amount cannot be negative"}`
