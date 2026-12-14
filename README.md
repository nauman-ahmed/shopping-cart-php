# Shopping Cart & Checkout (PHP → Symfony)

[![tests](https://github.com/nauman-ahmed/shopping-cart-php/actions/workflows/tests.yml/badge.svg)](https://github.com/nauman-ahmed/shopping-cart-php/actions/workflows/tests.yml)

A shopping cart and checkout REST API that I refactored in five stages, from a single messy PHP file to strict Domain-Driven Design on Symfony 8.1. The API stays the same in every stage; only the architecture changes, so each step can be compared directly.

There is also a **[TypeScript version](https://github.com/nauman-ahmed/shopping-cart-ts)**: the same domain ported to NestJS + PostgreSQL, with a React frontend, JWT authentication, OpenAPI docs and Docker.

Each stage is a git tag. Browse one with `git checkout stage-3`, or compare two with `git diff stage-3 stage-4 --stat`. The full write-up of every stage is in [docs/shopping-cart-book.pdf](docs/shopping-cart-book.pdf).

1. **Messy PHP** ([`stage-1`](../../tree/stage-1)): everything in one `index.php`
2. **Structured, clean code** ([`stage-2`](../../tree/stage-2)): Controller / Service / Repository layers + tests
3. **DDD lite** ([`stage-3`](../../tree/stage-3)): rich domain model, modules, value objects
4. **Strict DDD** ([`stage-4`](../../tree/stage-4)): Domain / Application / Infrastructure / UI, events, ports
5. **Symfony** ([`stage-5`](../../tree/stage-5), and `main`)

## Run it

```bash
composer install
composer serve                # php -S localhost:8000 public/index.php
composer test                 # 129 tests: unit, architecture, end-to-end
bin/console debug:router      # all routes
bin/console debug:messenger   # which handler reacts to which event
bin/console lint:container    # check the dependency injection wiring
```

Config lives in `.env` (`APP_ENV`, `DB_PATH`). Put local overrides in `.env.local` (not committed). The SQLite file is created on first use from `database/schema.sql`.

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

New with Symfony: a wrong HTTP method returns **405** (with an `Allow` header) instead of 404. Invalid JSON fields return field-level messages, e.g. `"quantity: This value should be of type int."`.

## What Symfony replaced

| Stage 4 (hand-made) | Stage 5 (Symfony) | Where |
|---|---|---|
| `Kernel` built ~30 objects with `new` | **DI container + autowiring**; only interface → adapter choices are written down | `config/services.yaml` |
| `Router` with regexes | **`#[Route]` attributes** on controllers | `src/*/UI/*Controller.php` |
| `Request::intField()` / `boolField()` | **`#[MapRequestPayload]`** → typed request DTOs, validated | `src/*/UI/Request/` |
| Kernel checked `X-User-Id` | **Value resolver**: any `CustomerId $customer` argument is filled from the header (else 401) | `src/Http/CurrentCustomerResolver.php` |
| `try/catch` in `Kernel::handle()` | **`kernel.exception` listener** → our JSON error format | `src/Http/ExceptionListener.php` |
| `SynchronousEventBus` + `subscribe()` | **Symfony Messenger** (`event.bus`), handlers registered by tags in YAML | `MessengerEventBus`, `config/packages/messenger.yaml` |
| `JsonResponse` / `Request` classes | **HttpFoundation** | — |
| `getenv('DB_PATH')` | **`.env` + `%env(resolve:DB_PATH)%`** | `.env`, `config/services.yaml` |

## What did NOT change

**Every class in `src/*/Domain/` and `src/*/Application/` is unchanged.** Symfony lives only in:
- `UI/` (controllers, request DTOs)
- `Infrastructure/` (the Messenger adapter)
- `src/Http/` (resolver, exception listener)
- `config/`

`tests/Unit/Architecture/LayerDependencyTest.php` now also fails if a Domain or Application class imports `Symfony\`, `Doctrine\` or `Psr\`. The domain, application and infrastructure unit tests run without booting Symfony at all.

```
              ┌──────────── Symfony ────────────┐
HTTP ──► Router ─► Value resolvers ─► UI Controller ─► Application ─► Domain
                   (CustomerId, DTO)                      │  ▲
                                                          ▼  │ ports
                                                   Infrastructure (PDO, Messenger adapter)
```

## Structure

```
config/          bundles, packages (framework, messenger, routing), services.yaml, routes.yaml
public/index.php Symfony Runtime front controller
bin/console      Symfony console
src/
  Kernel.php     Symfony MicroKernel
  Http/          CurrentCustomerResolver, ExceptionListener, ExceptionMapper, MoneyFormatter
  Shared/        Domain (Money, ids, events...), Application (ports), Infrastructure (PDO, Messenger bus...)
  Catalog/ Cart/ Inventory/ Ordering/ Payment/   each with Domain / Application / Infrastructure / UI
  Identity/      user lookup for the login check
```

## Next steps (not done)

- **Async events:** add a Messenger transport (Doctrine or RabbitMQ), route `OrderConfirmed` to it, and run `bin/console messenger:consume`. The outbox relay becomes a scheduled command.
- **Real auth:** Symfony Security with a JWT authenticator. `CurrentCustomerResolver` then reads the logged-in user.
- **Real payment:** provider webhook endpoint with signature check, idempotency key, and a unique provider event id.
- **Doctrine ORM** instead of PDO repositories (map entities with XML/PHP mapping, so the domain keeps no attributes), plus PostgreSQL.
- **Idempotency keys** for `POST /checkout`, coupons, pagination on `GET /orders`.
