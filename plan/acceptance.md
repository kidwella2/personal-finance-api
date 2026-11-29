# Personal Finance API Acceptance

## Endpoints

| Endpoint | Success case | Failure cases |
|---|---|---|
| `GET /` | `200` and a JSON body with `endpoints`. | None |
| `POST /login` | Valid credentials return `200` and a non-empty `token`. | Incorrect credentials return `401` and `error`. |
| `GET /budgets/current` | Valid token returns `200`, `month` (`YYYY-MM`), and a numeric `budget`. | Missing or invalid token returns `401` and `error`. |
| `PUT /budgets/current` | Valid token and `{"month","budget"}` create or replace the budget; `200` with the saved `month` and `budget`. | Missing/invalid token returns `401`; missing `month` returns `400`. |
| `GET /budgets/recurring-items` | Valid token returns `200` and an `items` array. | Missing or invalid token returns `401`. |
| `POST /budgets/recurring-items` | Valid token and a positive amount return `201` and the created item's `id`. | Missing/invalid token returns `401`; a negative amount returns `400`. |
| `DELETE /budgets/recurring-items/{id}` | Valid token and an existing item return `204`; it is no longer listed. | Missing/invalid token returns `401`; unknown ID returns `404`; non-numeric ID returns `400`. |
| `GET /transactions` | Valid token returns `200` and a `transactions` array. | Missing or invalid token returns `401`. |
| `POST /transactions` | Valid token and transaction data return `201` and the created transaction's `id`. | Missing/invalid token returns `401`; a negative amount, missing fields, malformed JSON, an array body, or invalid field values return `400`. |
| `DELETE /transactions/{id}` | Valid token and an existing transaction return `204`. | Missing/invalid token returns `401`; unknown ID returns `404`. |
| `GET /reports/monthly-spending?month=YYYY-MM` | Valid token and a valid month return `200`, that month, and numeric `budgeted`, `recurring_items_total`, `transactions_total`, and `balance`. | Missing/invalid token returns `401`; malformed month returns `400`. |
| Unknown path | None | `404` (for example `GET /teachers`). |
| Wrong method on a known path | None | `405` with an `Allow` header. |

## Examples

Real responses from the running Stage 1 API (captured 2026-11-29). `TOKEN` is
`john-demo-token`.

### Login and authentication

| Request | Status | Body |
|---|---|---|
| `POST /login` `{"username":"john","password":"Secret123"}` | `200` | `{"message":"Login successful","token":"john-demo-token","user":"john","expires_in":3600}` |
| `POST /login` `{"username":"john","password":"wrong"}` | `401` | `{"error":"Invalid username or password"}` |
| `GET /budgets/current` (no token) | `401` | `{"error":"Bearer token required"}` |
| `GET /budgets/current` (token `invalid-token`) | `401` | `{"error":"Invalid or expired token"}` |

### Current budget

| Request | Status | Body |
|---|---|---|
| `GET /budgets/current` (TOKEN) | `200` | `{"month":"2026-11","budget":3000}` |
| `PUT /budgets/current` `{"month":"2026-11","budget":3000}` (TOKEN) | `200` | `{"month":"2026-11","budget":3000}` |
| `PUT /budgets/current` `{"budget":3000}` (TOKEN) | `400` | `{"error":"month is required"}` |
| `PUT /budgets/current` (no token) | `401` | `{"error":"Bearer token required"}` |

### Recurring items

| Request | Status | Body |
|---|---|---|
| `GET /budgets/recurring-items` (TOKEN, none saved) | `200` | `{"items":[]}` |
| `POST /budgets/recurring-items` `{"name":"electric","amount":100}` (TOKEN) | `201` | `{"id":6}` |
| `GET /budgets/recurring-items` (TOKEN, after create) | `200` | `{"items":[{"id":6,"name":"electric","amount":100}]}` |
| `POST /budgets/recurring-items` `{"name":"electric","amount":-1}` (TOKEN) | `400` | `{"error":"amount must be a positive integer"}` |
| `POST /budgets/recurring-items` (no token) | `401` | `{"error":"Bearer token required"}` |
| `DELETE /budgets/recurring-items/6` (TOKEN) | `204` | (empty) |
| `DELETE /budgets/recurring-items/6` (TOKEN, again) | `404` | `{"error":"Recurring item not found"}` |
| `DELETE /budgets/recurring-items/1` (no token) | `401` | `{"error":"Bearer token required"}` |
| `GET /budgets/recurring-items/abc` (TOKEN) | `400` | `{"success":false,"error":"Invalid recurring item ID"}` |

### Transactions

| Request | Status | Body |
|---|---|---|
| `GET /transactions` (TOKEN, none saved) | `200` | `{"transactions":[]}` |
| `POST /transactions` `{"month":"2026-11","name":"gas","amount":40.87}` (TOKEN) | `201` | `{"id":6}` |
| `POST /transactions` `{"month":"2026-11","name":"gas","amount":-1}` (TOKEN) | `400` | `{"error":"amount cannot be negative"}` |
| `POST /transactions` `{}` (TOKEN) | `400` | `{"error":"month, name and amount are required"}` |
| `POST /transactions` `{bad json` (TOKEN) | `400` | `{"error":"month, name and amount are required"}` |
| `POST /transactions` `[1,2]` (TOKEN) | `400` | `{"error":"month, name and amount are required"}` |
| `POST /transactions` `{"month":"invalid","name":" ","amount":-1}` (TOKEN) | `400` | `{"error":"month must use YYYY-MM format"}` |
| `POST /transactions` (no token) | `401` | `{"error":"Bearer token required"}` |
| `DELETE /transactions/6` (TOKEN) | `204` | (empty) |
| `DELETE /transactions/6` (TOKEN, again) | `404` | `{"error":"Transaction not found"}` |
| `DELETE /transactions/1` (no token) | `401` | `{"error":"Bearer token required"}` |

### Monthly spending report

| Request | Status | Body |
|---|---|---|
| `GET /reports/monthly-spending?month=2026-11` (TOKEN, one 40.87 transaction, budget 3000) | `200` | `{"month":"2026-11","budgeted":3000,"recurring_items_total":0,"transactions_total":40.87,"balance":2959.13}` |
| `GET /reports/monthly-spending?month=invalid` (TOKEN) | `400` | `{"error":"month must use YYYY-MM format"}` |
| `GET /reports/monthly-spending?month=2026-11` (no token) | `401` | `{"error":"Bearer token required"}` |

### Routing

| Request | Status | Headers and body |
|---|---|---|
| `GET /teachers` (TOKEN) | `404` | `{"success":false,"error":"Resource not found"}` |
| `POST /transactions/1` (TOKEN) | `405` | `Allow: DELETE`; `{"success":false,"error":"Method not allowed"}` |
| `PUT /transactions` (TOKEN) | `405` | `Allow: GET, POST`; `{"success":false,"error":"Method not allowed"}` |