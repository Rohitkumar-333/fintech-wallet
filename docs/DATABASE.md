# Database Design — Fintech Wallet API

> **Submission deliverable:** database schema documentation for the Fintech Wallet API.  
> Executable migrations: `database/migrations/` · Postman/API setup: `README.md`

Financial-grade schema for the fintech wallet system. This document covers the three database design deliverables:

1. **ER diagram** — entity relationships (Mermaid code below)
2. **Migration files** — Laravel migrations in `database/migrations/`
3. **Indexing strategy** — per-table indexes aligned to query patterns

Run migrations:

```bash
php artisan migrate
```

---

## ER Diagram

Paste the block below into any Mermaid-compatible viewer (GitHub, Notion, mermaid.live) to render the diagram.

```mermaid
erDiagram
    erDiagram

    users {
        bigint id
        string email
        string status
        string password
        timestamp created_at
    }

    user_devices {
        bigint id
        bigint user_id
        string device_id
        string token_jti
        boolean is_active
    }

    wallets {
        bigint id
        bigint user_id
        decimal available_balance
        decimal locked_balance
        bigint version
        string status
        string currency
    }

    wallet_ledgers {
        bigint id
        string transaction_uuid
        bigint wallet_id
        string transaction_type
        string debit_credit
        decimal amount
        decimal opening_balance
        decimal closing_balance
        string reference_type
        bigint reference_id
        string status
        timestamp created_at
    }

    products {
        bigint id
        string name
        decimal price
        int inventory_quantity
        int reserved_quantity
        string status
    }

    orders {
        bigint id
        string order_number
        bigint user_id
        decimal total_amount
        string status
        string idempotency_key
        string transaction_uuid
    }

    order_items {
        bigint id
        bigint order_id
        bigint product_id
        int quantity
        decimal unit_price
        decimal line_total
    }

    withdrawals {
        bigint id
        bigint user_id
        bigint wallet_id
        decimal amount
        string status
        string idempotency_key
        string transaction_uuid
        timestamp processing_started_at
    }

    idempotency_keys {
        bigint id
        string key
        bigint user_id
        string route
        string request_hash
        string status
        datetime expires_at
    }

    api_logs {
        bigint id
        bigint user_id
        string method
        string path
        string correlation_id
        string idempotency_key
        int response_status
        timestamp created_at
    }

    users ||--|| wallets : owns
    users ||--o{ user_devices : tracks
    users ||--o{ orders : places
    users ||--o{ withdrawals : requests
    users ||--o{ idempotency_keys : stores
    users ||--o{ api_logs : generates

    wallets ||--o{ wallet_ledgers : records
    wallets ||--o{ withdrawals : debits

    orders ||--|{ order_items : contains
    products ||--o{ order_items : sold_in
```

### Relationship summary

```
users ──1:1── wallets ──1:N── wallet_ledgers
users ──1:N── user_devices
users ──1:N── orders ──1:N── order_items ──N:1── products
users ──1:N── withdrawals ──N:1── wallets
users ──1:N── idempotency_keys
users ──0:N── api_logs
```

Orders and withdrawals link to ledger rows via `transaction_uuid` (logical join, not a foreign key).

---

## Migration Files

All migrations live under `database/migrations/`. They run in filename order.

### Application domain migrations

| Migration file | Tables / changes | Module |
|----------------|------------------|--------|
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` | Auth |
| `2026_06_05_100002_create_wallets_table.php` | `wallets` + balance CHECK constraints | Wallet |
| `2026_06_05_100003_create_wallet_ledgers_table.php` | `wallet_ledgers` (immutable, no `updated_at`) | Ledger |
| `2026_06_05_100004_create_products_table.php` | `products` + inventory CHECK constraints | Products |
| `2026_06_05_100005_create_orders_table.php` | `orders` | Orders |
| `2026_06_05_100006_create_order_items_table.php` | `order_items` | Orders |
| `2026_06_05_100007_create_withdrawals_table.php` | `withdrawals` | Withdrawals |
| `2026_06_05_100008_create_idempotency_keys_table.php` | `idempotency_keys` | Idempotency |
| `2026_06_05_100009_create_api_logs_table.php` | `api_logs` | Logging |
| `2026_06_05_110001_create_user_devices_table.php` | `user_devices` | Auth |
| `2026_06_05_183304_create_permission_tables.php` | `roles`, `permissions`, `model_has_roles`, etc. | Auth (Spatie) |
| `2026_06_05_200001_align_wallet_ledger_transaction_types.php` | Aligns `wallet_ledgers.transaction_type` enum | Ledger |
| `2026_06_06_100001_add_correlation_id_to_api_logs_table.php` | Adds `correlation_id` to `api_logs` | Logging |

### Infrastructure migrations (Laravel defaults)

| Migration file | Tables | Purpose |
|----------------|--------|---------|
| `0001_01_01_000001_create_cache_table.php` | `cache`, `cache_locks` | Cache + distributed locks |
| `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` | Queue workers |

### Migration conventions

- **Money:** `DECIMAL(19,4)` on all monetary columns — never float.
- **CHECK constraints:** Applied via `Database\Support\MigrationChecks::mysql()` — enforced on MySQL, skipped on SQLite (tests).
- **Foreign keys:** `restrictOnDelete` on financial tables; `cascadeOnDelete` only where safe (e.g. `order_items` → `orders`).
- **Ledger immutability:** `wallet_ledgers` has `created_at` only — no `updated_at`.

---

## Indexing Strategy

Indexes are chosen to match real query patterns: login, paginated history, idempotency lookups, worker polling, and admin reporting.

### Design principles

| Principle | Application |
|-----------|-------------|
| Unique constraints as indexes | `email`, `order_number`, `idempotency_key` — prevent duplicates at the DB layer |
| Composite indexes match `WHERE` + `ORDER BY` | e.g. `(wallet_id, created_at, id)` for ledger history pagination |
| Status indexes for queues | `(status, processing_started_at)` on withdrawals for stuck-job recovery |
| Covering lookup paths | `(user_id, key, route)` on idempotency for middleware hot path |
| No over-indexing write-heavy tables | Ledger gets indexes only for read/report paths; writes are append-only |

### Per-table indexes

#### `users`
| Index | Reason |
|-------|--------|
| `UNIQUE(email)` | Login lookup |
| `status` | Filter suspended accounts |

#### `wallets`
| Index | Reason |
|-------|--------|
| `UNIQUE(user_id)` | One wallet per user (v1) |
| `status` | Find frozen wallets for admin |

#### `wallet_ledgers`
| Index | Reason |
|-------|--------|
| `(wallet_id, created_at, id)` | Paginated wallet history |
| `transaction_uuid` | Group entries for one business operation |
| `(reference_type, reference_id)` | Find ledger rows for an order/withdrawal |
| `status` | Reconciliation for pending/failed entries |
| `(transaction_type, created_at)` | Financial reporting by operation |

#### `products`
| Index | Reason |
|-------|--------|
| `status` | Active catalog queries |
| `(status, inventory_quantity)` | Low-stock monitoring |

#### `orders`
| Index | Reason |
|-------|--------|
| `UNIQUE(order_number)` | External reference |
| `UNIQUE(idempotency_key)` | Prevent duplicate orders on retry |
| `(user_id, created_at)` | User order history |
| `status` | Admin order queues |
| `transaction_uuid` | Join to ledger |

#### `order_items`
| Index | Reason |
|-------|--------|
| `UNIQUE(order_id, product_id)` | One line per product per order |
| `product_id` | Sales-by-product reports |

#### `withdrawals`
| Index | Reason |
|-------|--------|
| `UNIQUE(idempotency_key)` | Prevent duplicate withdrawal requests |
| `(user_id, status)` | User withdrawal history |
| `(status, processing_started_at)` | Workers find stuck/processing rows |
| `(wallet_id, status)` | Wallet-level audit |

#### `idempotency_keys`
| Index | Reason |
|-------|--------|
| `UNIQUE(user_id, key, route)` | Primary idempotency lookup |
| `status` | Find in-flight requests |
| `expires_at` | TTL cleanup job |
| `request_hash` | Conflict detection (same key, different body) |

#### `api_logs`
| Index | Reason |
|-------|--------|
| `created_at` | Time-range queries / retention |
| `(user_id, created_at)` | Per-user activity |
| `(method, path, created_at)` | Endpoint monitoring |
| `response_status` | Error alerting |
| `idempotency_key` | Trace retries end-to-end |
| `correlation_id` | Cross-request tracing |

#### `failed_jobs`
| Index | Reason |
|-------|--------|
| `UNIQUE(uuid)` | Dead-letter identification |
| `(connection, queue, failed_at)` | Admin failed-job dashboard |

---

## Tables

| Table | Module | Notes |
|-------|--------|-------|
| `users` | Auth | Extended with `status`; roles via Spatie permission tables |
| `user_devices` | Auth | JWT device tracking |
| `wallets` | Wallet | Balance cache — never updated outside Ledger |
| `wallet_ledgers` | Ledger | Immutable append-only source of truth |
| `products` | Products | Catalog + inventory |
| `orders` | Orders | Links to ledger via `transaction_uuid` |
| `order_items` | Orders | Price snapshot at purchase |
| `withdrawals` | Withdrawals | Async payout with retry tracking |
| `idempotency_keys` | Idempotency | Durable replay store |
| `api_logs` | Logging | Request/response audit with correlation IDs |
| `failed_jobs` | Queue | Laravel default migration |

Spatie permission tables: `roles`, `permissions`, `model_has_roles`, etc.

---

## Financial consistency rules

1. **Ledger is authoritative** — `wallet_ledgers` records every movement with `opening_balance` / `closing_balance`.
2. **Wallet is a projection** — `available_balance` + `locked_balance` updated only inside DB transactions with `SELECT FOR UPDATE`.
3. **Immutable ledger** — no `updated_at` on `wallet_ledgers`; entries are never updated or deleted.
4. **CHECK constraints** — balances and amounts cannot go negative (MySQL only; skipped on SQLite tests).
5. **DECIMAL(19,4)** — all monetary values; never float.

### Balance model

```
available_balance  → spendable now
locked_balance     → reserved (pending withdrawal hold)
total_balance      → available + locked (computed, not stored)
```

Withdrawal types move funds between available and locked via `withdrawal_request`, `withdrawal_processed`, and `withdrawal_reversed` ledger entries.

---

## Schema additions beyond minimum spec

| Addition | Table | Why |
|----------|-------|-----|
| `currency` | wallets | Future multi-currency; unique per user in v1 |
| `status` | wallets | Admin freeze |
| `reserved_quantity` | products | Prevents overselling under concurrent orders |
| `wallet_id` | withdrawals | Required to debit the correct wallet |
| `idempotency_key` | orders, withdrawals | Ties domain rows to idempotency layer |
| `transaction_uuid` | orders, withdrawals | Links domain entity to ledger entries |
| `user_id`, `route`, `expires_at` | idempotency_keys | Idempotency contract |
| `correlation_id` | api_logs | Request tracing across services |

---

## CHECK constraints

| Table | Constraint |
|-------|------------|
| wallets | `available_balance >= 0`, `locked_balance >= 0` |
| wallet_ledgers | `amount > 0` |
| products | `price >= 0`, inventory/reserved non-negative |
| orders | `total_amount >= 0` |
| order_items | `quantity > 0`, prices non-negative |
| withdrawals | `amount > 0`, `retry_count <= 255` |

Applied via `Database\Support\MigrationChecks::mysql()` — skipped on SQLite test runs.

---

## Transaction boundaries (schema support)

| Operation | Tables touched | Lock order |
|-----------|----------------|------------|
| Topup | idempotency_keys → wallet_ledgers → wallets | wallet |
| Order | products → wallet_ledgers → wallets → orders → order_items | product → wallet |
| Withdrawal | idempotency_keys → wallet_ledgers → wallets → withdrawals | wallet |

All within a single `DB::transaction()` with `lockForUpdate()` on wallet and product rows.

See `docs/ARCHITECTURE.md` for system-level design.
