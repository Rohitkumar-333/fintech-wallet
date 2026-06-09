# Fintech Wallet API — Architecture

Production-grade Laravel 13 fintech backend with immutable ledger, idempotency, and queue-safe processing.

## Stack

| Component | Technology |
|-----------|------------|
| Framework | Laravel 13, PHP 8.3 |
| Database | MySQL 8+ |
| Cache / Queue / Locks | Redis 7 via **phpredis** extension |
| Auth | JWT (tymon/jwt-auth) + device tracking |
| RBAC | spatie/laravel-permission |
| API Docs |

---

## 1. Folder Structure

```
app/
├── Modules/
│   ├── Auth/           Users, JWT, login/register, device tracking
│   ├── Wallet/         Wallet lifecycle, balance reads
│   ├── Ledger/         Single write path for money (immutable ledger)
│   ├── Products/       Catalog, stock, reservations
│   ├── Orders/         Order creation, payment orchestration
│   ├── Withdrawals/    Withdrawal requests, payout flow, Redis job locks
│   ├── Admin/          Approvals, reports, ledger audit
│   ├── Idempotency/    Idempotency-Key storage and replay
│   └── Logging/        API logs, correlation IDs, queue monitoring
├── Shared/             Money, ApiResponse, ModuleGenerator
├── Console/Commands/   make:module scaffolding
├── Jobs/               Queue jobs (BaseJob with retry policy)
└── Providers/
```

Each module contains: `DTOs`, `Enums`, `Exceptions`, `Http`, `Models`, `Repositories`, `Services`.

Generate a new module:

```bash
php artisan make:module Notifications --routes --register --test
```

---

## 2. Domain-Driven Module Separation

| Module | Owns | May call | Must NOT |
|--------|------|----------|----------|
| Auth | Users, JWT, devices | — | Touch balances |
| Wallet | Wallet lifecycle | Ledger | Update balance directly |
| Ledger | Transactions, ledger entries | DB (locked) | Know HTTP/orders |
| Products | Catalog, stock | DB (locked) | Touch wallet |
| Orders | Orders, payment flow | Ledger, Products | Update wallet directly |
| Withdrawals | Withdrawal lifecycle | Ledger, Queue, Redis locks | Double-process payout |
| Admin | Ops, reports | Read services | Bypass ledger |
| Idempotency | Key storage, replay | DB | Business logic |
| Logging | API audit logs | Events | Mutate domain state |

**Queue processing** lives in `app/Jobs/` and `app/Modules/Withdrawals/Jobs/`.

---

## 3. Environment Variables

See `.env.example`. Key groups:

- **App:** `APP_NAME`, `APP_URL`
- **DB:** `DB_*` (MySQL)
- **Redis:** `REDIS_CLIENT=phpredis`, `REDIS_DB`, `REDIS_CACHE_DB`, `REDIS_QUEUE_DB`
- **Cache:** `CACHE_STORE=redis`
- **Queue:** `QUEUE_CONNECTION=redis`, `WITHDRAWAL_QUEUE=critical`
- **JWT:** `JWT_SECRET`, `JWT_TTL`, `JWT_BLACKLIST_ENABLED`
- **Fintech:** `WALLET_*`, `WITHDRAWAL_*`, `IDEMPOTENCY_*`

**Requires the PHP redis extension** (`phpredis`) — not Predis.

---

## 4. Queue Architecture

**Queues:** `critical` → `default` → `low`

| Queue | Use case |
|-------|----------|
| critical | Withdrawal processing |
| default | General async work |
| low | Reports, analytics |

**Job policy (BaseJob):**
- `$tries = 3`
- `$backoff = [10, 60, 300]`
- `$timeout = 120`
- `after_commit = true` on redis connection
- `failed()` logs to errors channel; withdrawals reverse funds on exhausted retries

**Rule:** Money movement happens synchronously in the API transaction. Jobs handle external payout side effects only.

**Recovery:** `php artisan withdrawals:recover-stuck` runs every 5 minutes via scheduler.

---

## 5. Redis Usage Strategy

| DB | Purpose | Key pattern |
|----|---------|-------------|
| 0 (default) | Distributed locks, rate limits | `lock:withdrawal:{id}` |
| 1 (cache) | Laravel cache store | `fintech-wallet-cache-*` |
| 2 (queue) | Laravel queue keys | — |

Configured in `config/fintech.php` under `redis.keys` and `redis.ttl`.

**Never store authoritative balances in Redis alone** — MySQL + ledger is source of truth.

`WithdrawalJobLockService` uses `Cache::lock()` to prevent duplicate withdrawal workers.

---

## 6. ER Diagram

```
users ──1:1── wallets ──1:N── wallet_ledgers
users ──1:N── user_devices
users ──1:N── orders ──1:N── order_items ──N:1── products
users ──1:N── withdrawals ──N:1── wallets
users ──1:N── idempotency_keys
users ──0:N── api_logs
```

### Money flows

| Operation | Ledger type | Effect on available |
|-----------|-------------|---------------------|
| Topup | wallet_topup | credit |
| Order | order_payment | debit |
| Withdrawal request | withdrawal_request | available ↓, locked ↑ |
| Withdrawal complete | withdrawal_processed | locked ↓ |
| Withdrawal failed | withdrawal_reversed | available ↑, locked ↓ |

See `docs/DATABASE.md` for indexes and CHECK constraints.

---

## 7. Transaction Boundaries

**Golden rule:** One business operation = one DB transaction.

| Operation | Transaction scope | Locks |
|-----------|-------------------|-------|
| Topup | Idempotency → ledger credit | wallets FOR UPDATE |
| Create order | Reserve stock → debit → order | products, wallets FOR UPDATE |
| Withdrawal request | Lock funds → create withdrawal | wallets FOR UPDATE |
| Process withdrawal (job) | Payout → finalize or reverse | withdrawal row + Redis lock |

**Lock order:** product → wallet (prevents deadlocks)

**Isolation:** MySQL REPEATABLE READ + explicit `SELECT FOR UPDATE`

---

## 8. API Layer

- Base prefix: `/api/v1`
- JWT auth on protected routes
- Spatie permissions per endpoint
- `Idempotency-Key` required on POST topup, orders, withdrawals
- Correlation ID on all API requests (Logging module)
- Standard JSON envelope via `App\Shared\Http\Responses\ApiResponse`

API reference: Postman collection at `docs/postman/fintech-wallet.postman_collection.json`.

---

## 9. Testing

```bash
composer test
```

Uses SQLite in-memory with `QUEUE_CONNECTION=sync`. MySQL CHECK constraints are skipped in test migrations.

---

## 10. Build Order (reference)

1. Ledger + Wallet
2. Idempotency
3. Auth (JWT + devices)
4. Products
5. Orders
6. Withdrawals + Queue jobs
7. Admin + Logging
8. Feature tests
