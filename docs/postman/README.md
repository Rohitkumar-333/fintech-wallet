# Postman Collection

**File:** `fintech-wallet.postman_collection.json`

## Import

1. Open Postman → **Import** → select this JSON file.
2. Set the collection variable **`baseUrl`**:
   - Local (`php artisan serve`): `http://127.0.0.1:8000/api/v1`
   - Docker: `http://localhost:8080/api/v1`

## Authentication

1. Run **Auth → Login** with a seeded user (see root `README.md`).
2. The test script stores the JWT in `{{token}}` for subsequent requests.

## Headers

Money-moving POST requests (topup, orders, withdrawals) include:

- `Authorization: Bearer {{token}}`
- `Idempotency-Key: {{idempotencyKey}}` (auto-generated GUID)
- `X-Correlation-ID: {{correlationId}}`

## Folders

| Folder | Endpoints |
|--------|-----------|
| Auth | Register, login, logout |
| Wallet | Balance, topup, history, ledger |
| Products & Orders | Catalog, create/list orders |
| Withdrawals | Request, list, show |
| Admin | Pending withdrawals, approve/reject, reports |
| Ledger | Audit, trace |
