# Shopping Cart & Checkout (plain PHP)

A practice project that grows step by step. Each stage is a git tag.

1. **Messy PHP** (`stage-1`): everything in one `index.php`
2. **Structured, clean code** (`stage-2`): Controller / Service / Repository layers + tests
3. **DDD lite** (`stage-3`): rich domain model, modules, value objects
4. **Strict DDD** ← *we are here*
5. Symfony

## Run it

```bash
composer install
composer serve        # = php -S localhost:8000 public/index.php
composer test         # 132 tests: unit, architecture, end-to-end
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

## Structure: every module has the same 4 layers

```
src/<Module>/
  Domain/          entities, value objects, aggregates, repository INTERFACES, domain events, exceptions
                   -> pure PHP: no PDO, no HTTP, no other modules
  Application/     use cases (commands), queries + read DTOs, ports (interfaces it needs), event handlers
  Infrastructure/  PDO repositories, SQL read models, adapters that implement the ports
  UI/              controllers: HTTP -> command/query -> JSON
```

```
Modules:  Catalog  Cart  Inventory  Ordering  Payment   (+ Identity for the login check)
Shared/   Domain: Money, Quantity, Totals, typed ids (CustomerId, ProductId, OrderId), AggregateRoot, DomainEvent
          Application: TransactionManager, EventBus (ports)
          Infrastructure: Database, PdoTransactionManager, SynchronousEventBus, IdSequence, VersionTracker
Http/     Request, JsonResponse, Router, HttpException, ExceptionMapper
Kernel    composition root: plugs adapters into ports, subscribes event handlers, registers routes
```

**Dependency rule:** `UI → Application → Domain ← Infrastructure`. It's enforced by `tests/Unit/Architecture/LayerDependencyTest.php`.

## How the modules talk to each other

```
POST /checkout
  Ordering  CheckoutService
     ├─ CheckoutSource port ──► CartCheckoutSource adapter ──► Cart's CartQuery (current prices)
     ├─ Order::place()  records  OrderPlaced
     └─ EventBus.publish(OrderPlaced)           (same transaction)
            ├─ outbox_events  ← stored as JSON
            ├─ Inventory  StockReservationHandler::onOrderPlaced   → Stock::reserve()  (may throw → rollback)
            └─ Cart       CheckOutCartWhenOrderPlaced              → Cart::checkOut()

POST /orders/{id}/payments
  Payment   PaymentService
     ├─ Orders port ──► OrderingAdapter ──► Ordering's OrderQueries / OrderPaymentService
     ├─ Payment::succeeded()/failed()  saved
     └─ Ordering confirms/cancels the Order → OrderConfirmed / OrderCancelled
            └─ Inventory confirmSale() / release()
```

Modules know **ids** (shared kernel), **published events**, and **ports**, and nothing else from each other.

## Stage 3 → stage 4

| Stage 3 (DDD lite) | Stage 4 (strict DDD) |
|---|---|
| Flat module folders | `Domain / Application / Infrastructure / UI` in every module |
| Plain `int` ids | Typed ids: `CartId`, `OrderId`, `ProductId`... A wrong id type is a `TypeError` |
| `assignId()` after INSERT | `repository->nextIdentity()` before creating (from `id_sequences`); aggregates are complete from birth |
| `version` field in entities | `VersionTracker` in the repository; the domain doesn't know about locking |
| Checkout service changed Cart + Stock + Order | Checkout changes only `Order`; Inventory and Cart react to `OrderPlaced` |
| `Ordering` imported `Cart\CartItem` | Ports + adapters (anti-corruption layer); modules share only ids and events |
| CartItem held name + price | CartItem holds only product id + quantity; prices come from the catalog when read |
| Services returned aggregates to controllers | Commands return ids; controllers read results through queries (CQRS) |
| No events | Domain events + **transactional outbox** table |
| Layer rules by convention | Layer rules checked by an architecture test |

## Known trade-offs (talk about these in a review)

- **Synchronous event handlers in one transaction.** This is simple and strongly consistent: if stock is missing, the order is rolled back. The price is that modules still run together. **Next step:** a relay publishes `outbox_events` to RabbitMQ, handlers become async, and failures are handled with compensating actions (saga).
- **The outbox has no relay worker yet.** Events are stored but never sent.
- **The re-entrant transaction manager** lets Payment's use case call Ordering's use case inside one transaction. With separate services this becomes a saga.
- **Unused sequence numbers** (e.g. when adding a product that's already in the cart). Gaps in ids are normal (PostgreSQL sequences have them too).
- **More files and indirection.** That's worth it for a large team and domain, but overkill for a small CRUD app.
- **Still open:** fake auth, fake payment (→ webhook), N+1 on `GET /orders`, no pagination, coupons or idempotency keys.
