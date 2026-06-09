# Fintech Wallet API (v2)

Laravel fintech wallet API with modular architecture, JWT auth, immutable ledger, and queue-based withdrawals.

## Submission Contents

| Requirement | Location |
|-------------|----------|
| **Source code** | Repository root (`app/`, `routes/`, `config/`, `database/`, etc.) |
| **README** | `README.md` (this file) |
| **Database schema** | `docs/DATABASE.md` — ER diagram, migrations list, indexes, constraints |
| **Postman collection** | `docs/postman/fintech-wallet.postman_collection.json` |
| **Environment setup** | [Environment Setup Instructions](#environment-setup-instructions) below |
| **Migrations (executable schema)** | `database/migrations/` |
| **Environment template** | `.env.example` |

---

## Environment Setup Instructions

Choose **local (XAMPP / native PHP)** or **Docker**. Both require MySQL 8+, Redis 7+, and the PHP **redis** extension (`phpredis`) when not using Docker.

### Option A — Local (XAMPP / native PHP)

**1. Prerequisites**

| Tool | Version | Notes |
|------|---------|-------|
| PHP | 8.3+ | Enable `pdo_mysql`, `redis` (phpredis) in `php.ini` |
| MySQL | 8+ | Create database `fintech_wallet` |
| Redis | 7+ | Server running on `127.0.0.1:6379` |
| Composer | 2.x | Dependency manager |

**2. Install and configure**

```bash
composer install
cp .env.example .env
```

Edit `.env`:

```env
APP_URL=http://127.0.0.1:8000
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fintech_wallet
DB_USERNAME=root
DB_PASSWORD=          # your MySQL password

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
QUEUE_CONNECTION=redis
CACHE_STORE=redis
SESSION_DRIVER=redis
```

**3. Initialize application**

```bash
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan serve
```

API base URL: `http://127.0.0.1:8000/api/v1`

**4. Start queue worker** (required for withdrawal processing)

```bash
php artisan queue:work redis --queue=critical,default,low --tries=3
```

Or run server + worker together:

```bash
composer dev
```

**5. Verify**

```bash
composer test
curl http://127.0.0.1:8000/up
```

---

### Option B — Docker (recommended)

No local PHP/MySQL/Redis install needed. See [Docker](#docker) for service details.

```bash
cp .env.example .env
```

Set in `.env` for Docker MySQL:

```env
DB_DATABASE=fintech_wallet
DB_USERNAME=fintech
DB_PASSWORD=secret
APP_URL=http://localhost:8080
```

```bash
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan jwt:secret
docker compose exec app php artisan migrate --seed
```

API base URL: `http://localhost:8080/api/v1`

Queue worker and scheduler start automatically via `docker-compose.yml`.

---

### Postman setup

1. Import `docs/postman/fintech-wallet.postman_collection.json` into Postman.
2. Set collection variable **`baseUrl`**:
   - Local: `http://127.0.0.1:8000/api/v1`
   - Docker: `http://localhost:8080/api/v1`
3. Run **Auth → Login** (or use seeded users below) — the collection saves the JWT to `{{token}}`.
4. Money-moving requests (topup, orders, withdrawals) send `Idempotency-Key` automatically via `{{idempotencyKey}}`.

---

### Default users (after seed)

| Email | Password | Role |
|-------|----------|------|
| admin@example.com | password123 | admin |
| test@example.com | password123 | user |
| jane@example.com | password123 | user |

---

## Requirements

- PHP 8.3+ with **redis** extension (`phpredis`)
- MySQL 8+ (SQLite for tests)
- Redis 7 (cache, queues, distributed locks)
- Composer

## Quick start

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate --seed
php artisan serve
```

Run the queue worker for async withdrawals:

```bash
php artisan queue:work redis --queue=critical,default,low --tries=3
```

## Docker

PHP 8.3 FPM + Nginx + MySQL 8 + Redis 7 + queue worker + scheduler.

**Services**

| Service | Container | Port (host) |
|---------|-----------|-------------|
| API (Nginx) | `fintech_nginx` | `8080` |
| MySQL | `fintech_mysql` | `3307` (avoids XAMPP on 3306) |
| Redis | `fintech_redis` | `6379` |
| Queue worker | `fintech_queue` | — |
| Scheduler | `fintech_scheduler` | — |

**First-time setup**

```bash
cp .env.example .env
# Set DB_PASSWORD=secret and DB_USERNAME=fintech for Docker MySQL
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan jwt:secret
docker compose exec app php artisan migrate --seed
```

API: [http://localhost:8080/api/v1](http://localhost:8080/api/v1)

**Useful commands**

```bash
docker compose exec app php artisan test
docker compose logs -f queue
docker compose down
docker compose down -v   # also removes mysql/redis volumes
```

`docker-compose.yml` overrides `DB_HOST` and `REDIS_HOST` inside containers. MySQL uses `REPEATABLE-READ` isolation (see `docker/mysql/my.cnf`).

---

## Architecture Decisions

Modular monolith under `app/Modules/` — each domain owns its routes, services, repositories, and DTOs. Financial writes never bypass the ledger.

| Module | Responsibility |
|--------|----------------|
| **Auth** | JWT login/register, device tracking, RBAC |
| **Wallet** | Balance, topup, history |
| **Ledger** | Immutable ledger writes, audit/trace |
| **Products** | Product catalog |
| **Orders** | Order creation, wallet debit |
| **Withdrawals** | Request, queue job, Redis job locks |
| **Admin** | Approve/reject withdrawals, reports |
| **Idempotency** | Idempotency-Key middleware |
| **Logging** | API logs, correlation IDs |

| Decision | Choice | Rationale |
|----------|--------|-----------|
| Structure | Modular monolith | Clear domain boundaries without microservice overhead |
| Money writes | Single `LedgerService` path | One authoritative write path; wallet is a projection |
| Data access | Repository interfaces + DTOs | Services stay free of direct Eloquent |
| Auth | JWT + Spatie permissions | Stateless API with role/permission per endpoint |
| Balance model | `available` + `locked` | Supports withdrawal holds without double-spending |
| Async work | Redis queues | Withdrawal payout runs outside the HTTP request |
| Idempotency | Durable DB store | Safe retries on POST topup, orders, withdrawals |
| Tests | SQLite in-memory | Fast CI; MySQL CHECK constraints skipped in tests |

Services use **repository interfaces** and **DTOs** — no direct Eloquent in services.

Scaffold a new module (inline templates, no stub files):

```bash
php artisan make:module Notifications --routes --register --test
```

---

## Transaction Handling Strategy

**Golden rule:** one business operation = one DB transaction.

| Operation | Transaction scope | Row locks |
|-----------|-------------------|-----------|
| Topup | Idempotency record → ledger credit → wallet update | `wallets FOR UPDATE` |
| Create order | Lock products → debit wallet → create order/items | `products`, `wallets FOR UPDATE` |
| Withdrawal request | Create withdrawal → lock funds in ledger | `wallets FOR UPDATE` |
| Process withdrawal (job) | Payout → finalize or reverse | `withdrawals FOR UPDATE` + Redis lock |

All money movement flows through `LedgerService`, which:

1. Opens a `DB::transaction()`.
2. Locks the wallet row with `SELECT FOR UPDATE`.
3. Validates balance and wallet status.
4. Appends an immutable ledger entry with opening/closing balances.
5. Updates the wallet projection (`available_balance`, `locked_balance`).

Orders lock product rows **before** the wallet (sorted by product ID) to prevent deadlocks. MySQL isolation is `REPEATABLE READ` with explicit pessimistic locks — see [Concurrency Handling](#concurrency-handling).

Domain rows (`orders`, `withdrawals`) store `transaction_uuid` to link back to ledger entries. See `docs/DATABASE.md` for schema detail.

---

## Concurrency Handling

The system uses **pessimistic row-level locking** (`SELECT FOR UPDATE`) inside single DB transactions — not optimistic locking. All financial writes go through `LedgerService`, which locks the wallet row before reading or updating balances so concurrent requests cannot double-spend.

**Isolation:** MySQL `REPEATABLE READ` plus explicit row locks.

**Lock order:** product rows first, then wallet (prevents deadlocks when orders touch both).

### Simultaneous order requests

Each order runs in one `DB::transaction()`:

1. Product rows are locked in sorted ID order (`ProductRepository::lockManyForUpdate`).
2. Inventory is decremented under the product lock.
3. The wallet is locked and debited via `LedgerService::debit`.
4. The order is marked paid.

Concurrent orders for the same product or wallet are serialized at the row level. A second request either waits or fails with insufficient inventory/funds once the first commits.

### Simultaneous withdrawals

**At request time (synchronous):**

1. Wallet row is locked inside a DB transaction.
2. Funds move from `available_balance` to `locked_balance` via `LedgerService::lockForWithdrawal`.
3. A pending withdrawal record is created.

**During async processing (queue worker):**

1. `ProcessWithdrawalJob` is unique per withdrawal (`ShouldBeUnique`) and dispatched after DB commit (`ShouldQueueAfterCommit`).
2. `WithdrawalJobLockService` acquires a Redis distributed lock (`Cache::lock`) so only one worker processes a given withdrawal.
3. The withdrawal row is locked with `lockForUpdate` and status checks skip terminal or in-flight states.

### Double-spending prevention

| Layer | Mechanism |
|-------|-----------|
| Wallet lock | Only one transaction can mutate a wallet balance at a time |
| Post-lock balance check | Debits rejected if `available_balance` is insufficient after the lock |
| Available + locked model | Withdrawals reserve funds before payout; the same balance cannot be spent twice |
| Immutable ledger | Every movement records opening and closing balances |
| DB constraints | MySQL `CHECK` constraints keep balances non-negative |
| Idempotency | `Idempotency-Key` on money-moving POSTs; duplicate keys replay the stored response |

The `wallets.version` column is incremented on each update for audit/observability — it is **not** used for optimistic concurrency control.

See `docs/ARCHITECTURE.md` (§7 Transaction Boundaries) and `docs/DATABASE.md` for schema-level detail.

---

## Retry Mechanism

Retries apply to **async withdrawal jobs** and are configured in `config/fintech.php`.

| Setting | Default | Purpose |
|---------|---------|---------|
| `fintech.job.max_tries` | `3` | Laravel re-attempts failed jobs up to 3 times |
| `fintech.job.backoff` | `[10, 60, 300]` | Exponential backoff in seconds between attempts |
| `fintech.job.timeout` | `120` | Max seconds a single job run may take |

`ProcessWithdrawalJob` extends `BaseJob`, which applies the above policy. On each attempt, `WithdrawalProcessorService` calls the payout processor; transient failures throw and Laravel schedules the next retry with backoff.

**After all retries are exhausted:**

1. `ProcessWithdrawalJob::failed()` calls `WithdrawalProcessorService::handleExhaustedRetries()`.
2. Locked funds are released via `LedgerService::releaseWithdrawalLock`.
3. The withdrawal is marked `failed` and logged to the error channel.

**Stuck job recovery:** `php artisan withdrawals:recover-stuck` resets withdrawals stuck in `processing` beyond the configured threshold and re-dispatches their jobs.

HTTP money-moving endpoints do **not** auto-retry — clients must resend with the same `Idempotency-Key` (see below).

---

## Idempotency Implementation

Money-moving POST endpoints require an `Idempotency-Key` header. Enforced routes (see `config/idempotency.php`):

- `POST /api/v1/wallets/topup`
- `POST /api/v1/orders`
- `POST /api/v1/withdrawals`

**Flow (`EnsureIdempotency` middleware → `IdempotencyService`):**

1. **Begin** — lock the `idempotency_keys` row (`SELECT FOR UPDATE`) for `(user_id, key, route)`.
2. **Duplicate key, same body** — if already `completed`, replay the stored JSON response (HTTP 200).
3. **Duplicate key, different body** — reject with HTTP 409.
4. **In-flight request** — reject with HTTP 409 if status is `processing`.
5. **New key** — mark `processing`, run the handler, then mark `completed` (store response) or `failed` (on error/non-2xx).

Records are stored in the `idempotency_keys` table with a SHA-256 hash of the request body for conflict detection and a 24-hour TTL (`IDEMPOTENCY_TTL_HOURS`). Domain tables (`orders`, `withdrawals`) also store `idempotency_key` with a unique index as a second line of defense.

---

## Queue Processing Approach

Withdrawals are processed asynchronously so the HTTP request returns immediately after funds are locked.

```
Request → lock funds (sync DB transaction) → dispatch ProcessWithdrawalJob → HTTP 201
                                                      ↓
                              Redis queue (critical) → worker → payout → complete/reverse
```

| Aspect | Implementation |
|--------|----------------|
| Connection | `QUEUE_CONNECTION=redis` (`REDIS_QUEUE_DB=2`) |
| Withdrawal queue | `critical` (configurable via `WITHDRAWAL_QUEUE`) |
| Job class | `ProcessWithdrawalJob` |
| Dispatch timing | `ShouldQueueAfterCommit` — job enters queue only after DB commit |
| Duplicate jobs | `ShouldBeUnique` per withdrawal ID + Redis `Cache::lock` in `WithdrawalJobLockService` |
| Worker command | `php artisan queue:work redis --queue=critical,default,low --tries=3` |
| Failed jobs | Stored in `failed_jobs`; withdrawal funds reversed after retry exhaustion |
| Monitoring | `QueueMonitoringListener` writes structured logs to `storage/logs/queue.log` |

Run the worker alongside the app (or use `composer dev` which starts server + worker + Vite):

```bash
php artisan queue:work redis --queue=critical,default,low --tries=3
```

Admin approval of a withdrawal triggers the same `ProcessWithdrawalJob` dispatch path.

---

## API

Base URL: `/api/v1`

Import and use the Postman collection: `docs/postman/fintech-wallet.postman_collection.json` (see [Postman setup](#postman-setup)).

---

## Database Schema

Full documentation: **`docs/DATABASE.md`**

Includes:

- Mermaid **ER diagram** (entity relationships)
- **Migration file** inventory (`database/migrations/`)
- **Indexing strategy** per table
- CHECK constraints and transaction boundaries

Apply schema:

```bash
php artisan migrate
# with sample data:
php artisan migrate --seed
```

---

## Documentation

- Architecture: `docs/ARCHITECTURE.md`
- Complete technical documentation: `docs/TECHNICAL_DOCUMENTATION.txt`
- Database design (ER diagram, migrations, indexes): `docs/DATABASE.md`
- Postman: `docs/postman/fintech-wallet.postman_collection.json` ([import guide](docs/postman/README.md))
- Docker: `docker-compose.yml` (see [Docker](#docker) above)
- Environment template: `.env.example`

## Tests

```bash
composer test
```
