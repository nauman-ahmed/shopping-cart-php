# Shopping Cart & Checkout (plain PHP)

A practice project that grows step by step. Each stage is a git tag.

1. **Messy PHP** (`stage-1`): everything in one `index.php`
2. **Structured, clean code** ← *we are here*
3. DDD lite
4. Strict DDD
5. Symfony

## Run it

```bash
composer install
composer serve        # = php -S localhost:8000 public/index.php
composer test         # 42 tests: unit + end-to-end
```

The SQLite file `shop.sqlite` is created the first time from `database/schema.sql`, with demo data. Delete it to reset.

**Demo data:** users 25 (Anna) and 26 (Ben). Products: 101 Wireless Mouse €25 (50 in stock), 102 Laptop €999 (1 in stock), 103 USB-C Cable €9 (0 in stock).

"Login" means sending the header `X-User-Id: 25`. The id must belong to an existing user.

## Endpoints

| Method | Path | Status |
|---|---|---|
| GET | `/products` | 200 (no login needed) |
| GET | `/cart` | 200 |
| POST | `/cart/items` `{"productId":101,"quantity":2}` | 201 new / 200 already in cart |
| PATCH | `/cart/items/{id}` `{"quantity":3}` | 200 / 404 |
| DELETE | `/cart/items/{id}` | 204 |
| DELETE | `/cart/items` | 204 |
| POST | `/checkout` | 201 / 400 empty / 409 out of stock |
| GET | `/orders` | 200 |
| GET | `/orders/{id}` | 200 / 403 / 404 |
| POST | `/orders/{id}/payments` `{"succeed":true}` | 201 / 409 (fake provider) |

## Structure (stage 2)

```
public/index.php        entry point: connect DB, build Kernel, handle request
src/
  Kernel.php            wires all objects by hand (manual DI) + routes + error handling
  Http/                 Request, JsonResponse, Router, MoneyFormatter
  Controller/           read the request -> call a service -> shape the JSON
  Service/              business rules (no HTTP, no SQL)
  Repository/           all SQL, always prepared statements
  Database/             PDO connection + TransactionManager
  Enum/                 CartStatus, OrderStatus, PaymentStatus
  Exception/            ApiException + 400/401/403/404/409 subclasses
database/schema.sql     tables, constraints, demo data
tests/E2E/              real HTTP requests against the running app
tests/Unit/             small, fast tests (price calculator, router, inventory SQL)
```

**Request flow:** `index.php` → `Kernel::handle()` → `Router::match()` → auth check → `Controller` → `Service` → `Repository` → SQLite.

Errors: a service throws, e.g., `ConflictException::insufficientStock(...)`. The Kernel catches every `ApiException` and turns it into JSON with the right status. Any other exception is logged and becomes a generic 500.

## What stage 2 fixed

| Stage 1 smell | Fix | Where |
|---|---|---|
| One big file | Layers: Controller / Service / Repository | `src/` |
| SQL built from strings (injection) | Prepared statements; user id must be a positive int | `Repository/*`, `Request::parseUserId()` |
| Copy-paste | One `activeCartId()`, one `PriceCalculator`, one error format | `CartService`, `PriceCalculator`, `JsonResponse::fromException()` |
| Magic strings | Backed enums | `Enum/` |
| No transaction in checkout | `TransactionManager::run()` | `CheckoutService`, `PaymentService` |
| Stock race (check-then-act) | Atomic `UPDATE ... WHERE available >= :qty` | `InventoryRepository::reserve()` |
| Double payment race | Compare-and-set `UPDATE ... WHERE status = 'PENDING_PAYMENT'` | `OrderRepository::changeStatus()` |
| No ownership check on cart items | Ownership is part of the SQL `WHERE` | `CartRepository::findItemForUser()` |
| No DB constraints | `UNIQUE(cart_id, product_id)`, `CHECK (quantity > 0)`, `CHECK (available >= 0)`, one active cart per user, foreign keys | `database/schema.sql` |
| 500 leaks internals | Log the details, send a generic message | `Kernel::handle()` |
| No tests | 42 tests; 5 security tests fail on stage 1 and pass now | `tests/` |

The API is **unchanged**: the same URLs, JSON and status codes. The 28 end-to-end tests written against stage 1 pass without changes.

## Still open (later stages)

- **Fake auth** (`X-User-Id`) → JWT or session
- **Fake payment** (the client says "succeed") → verified provider webhook
- **Anemic model:** data lives in plain arrays and rules live in services → entities like `Cart` and `Order` with methods (stage 3)
- **Money as `int`** → a `Money` value object (stage 3)
- **Order status rules spread across SQL** → a state machine inside `Order` (stage 3/4)
- **Exceptions named after HTTP** (`ConflictException`) → domain exceptions (`InsufficientStock`) mapped to HTTP in one place (stage 3)
- **Inconsistent JSON keys** (`unit_price` vs `unitPrice`) → kept on purpose so clients don't break; fix with an API version
- Coupons, idempotency keys, cart version (optimistic locking), reservation expiry, pagination
