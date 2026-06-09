# Modules

Domain-driven bounded contexts for the fintech wallet system.

| Module | Path | Responsibility |
|--------|------|----------------|
| Auth | `app/Modules/Auth` | JWT, users, login/register |
| Wallet | `app/Modules/Wallet` | Wallet lifecycle, balance reads |
| Ledger | `app/Modules/Ledger` | Immutable ledger, balance writes |
| Products | `app/Modules/Products` | Catalog, stock, reservations |
| Orders | `app/Modules/Orders` | Order creation, payment |
| Withdrawals | `app/Modules/Withdrawals` | Withdrawal requests, payouts |
| Admin | `app/Modules/Admin` | Freezes, approvals, reports |
| Idempotency | `app/Modules/Idempotency` | Idempotency-Key handling |
| Logging | `app/Modules/Logging` | Audit trail |

Queue processing: `app/Jobs/` (extends `BaseJob`).

See `docs/ARCHITECTURE.md` for full system design.
