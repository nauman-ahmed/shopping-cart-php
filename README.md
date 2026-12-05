# Shopping Cart & Checkout (plain PHP)

A practice project that grows step by step. Each stage is a git tag.

1. **Messy PHP** (`stage-1`): everything in one `index.php`
2. **Structured, clean code** (`stage-2`): Controller / Service / Repository layers + tests
3. **DDD lite** ← *we are here*
4. Strict DDD
5. Symfony

## Run it

```bash
composer install
composer serve        # = php -S localhost:8000 public/index.php
composer test         # 66 tests: 33 unit + 33 end-to-end
```

The SQLite file `shop.sqlite` is created the first time from `database/schema.sql`, with demo data. Delete it to reset.

**Demo data:** users 25 (Anna) and 26 (Ben). Products: 101 Wireless Mouse €25 (50 in stock), 102 Laptop €999 (1 in stock), 103 USB-C Cable €9 (0 in stock).

"Login" means sending the header `X-User-Id: 25`. The id must belong to an existing user.

## Endpoints (unchanged since stage 1)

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

New possible error: `409 CONCURRENT_MODIFICATION` when two requests change the same stock or order at the same moment (optimistic locking). The client can retry.

## Structure (stage 3): organised by business area

```
src/
  Shared/       Money, Quantity, Totals (value objects), DomainException, ConcurrencyConflict
  Catalog/      Product (entity), ProductRepository (interface) + Pdo..., ProductListQuery (read model)
  Cart/         Cart (aggregate root), CartItem, CartRepository + Pdo..., CartService, CartController
  Inventory/    Stock (aggregate root), StockRepository + Pdo..., InsufficientStock
  Ordering/     Order (aggregate root + state machine), OrderItem, CheckoutService, OrderService, controllers
  Payment/      Payment, PaymentRepository + Pdo..., PaymentService, PaymentController
  Http/         Request, JsonResponse, Router, HttpException, ExceptionMapper, MoneyFormatter
  Identity/     UserRepository (only for the login check)
  Database/     PDO connection + TransactionManager
  Kernel.php    wires interfaces to implementations, routes, error handling
```

## Stage 2 → stage 3

| Stage 2 (clean code) | Stage 3 (DDD lite) |
|---|---|
| Folders by technical job | Folders by business area (module) |
| Data = plain arrays, rules in services ("anemic model") | Rules **inside** objects: `$cart->addProduct()`, `$stock->reserve()`, `$order->confirmPayment()` |
| Money = `int` | `Money` value object (immutable, no negatives, currency checked) |
| `quantity > 0` checked in the service | `Quantity` value object: if you have one, it's valid |
| Order status rules in SQL `WHERE` | State machine in `OrderStatus::canTransitionTo()` |
| Repository per table, returns arrays | Repository per **aggregate**, returns objects; an **interface** + a PDO class |
| Atomic `UPDATE ... WHERE available >= ?` | Rule checked in `Stock`, concurrency guarded by **optimistic locking** (`version` column) |
| Exceptions named after HTTP (`ConflictException`) | Domain exceptions (`InsufficientStock`); `Http/ExceptionMapper` decides the status |
| Services had the logic | Application services only coordinate: load → call domain method → save |

## Key DDD words used here

- **Entity:** has an identity that stays the same while its data changes (`Product`, `CartItem`).
- **Value object:** no identity, compared by value, immutable (`Money`, `Quantity`, `Totals`, `OrderItem`).
- **Aggregate / aggregate root:** a group of objects changed as one unit. Outside code talks only to the root (`Cart` → its `CartItem`s).
- **Invariant:** a rule that must always be true ("a product appears once per cart"). The aggregate guarantees it.
- **Repository:** loads and saves a whole aggregate, and hides the database.
- **Application service:** one method per use case. It handles transactions, not rules.
- **Read model:** a simple query for screens that only read data (`ProductListQuery`).

## Known compromises (fixed in stage 4)

- **`assignId()` is public**, so the DB can give auto-increment ids. Strict DDD: generate ids before saving.
- **The domain imports across modules** (`Ordering` uses `Cart\CartItem`, `Payment` uses `Ordering\Order`). Strict DDD: modules talk through ids, events or application services.
- **Checkout changes 3 aggregates in one transaction.** Strict DDD prefers one per transaction, plus **domain events** (e.g. `OrderPlaced` → reserve stock).
- **No Domain / Application / Infrastructure / UI layers** inside each module yet. Controllers and PDO classes sit next to entities.
- **`version` lives in the entities.** It's a persistence detail visible in the domain.
- **Fake auth and fake payment** still remain, along with N+1 queries on `GET /orders`, no pagination, coupons or idempotency keys.
