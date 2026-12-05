# Shopping Cart & Checkout (plain PHP)

A practice project that grows step by step:

1. **Messy PHP** ← *we are here*
2. Structured, clean code (with tests first)
3. DDD lite
4. Strict DDD
5. Symfony

## Run it

```bash
php -S localhost:8000 index.php
```

The SQLite file `shop.sqlite` is created the first time with demo data. Delete it to reset.

**Demo data:** users 25 and 26. Products: 101 Wireless Mouse €25 (50 in stock), 102 Laptop €999 (1 in stock), 103 USB-C Cable €9 (0 in stock).

"Login" means sending the header `X-User-Id: 25`.

## Endpoints (stage 1)

| Method | Path | Status |
|---|---|---|
| GET | `/products` | 200 |
| GET | `/cart` | 200 |
| POST | `/cart/items` `{"productId":101,"quantity":2}` | 201 new / 200 already in cart |
| PATCH | `/cart/items/{id}` `{"quantity":3}` | 200 |
| DELETE | `/cart/items/{id}` | 204 |
| DELETE | `/cart/items` | 204 |
| POST | `/checkout` | 201 → order `PENDING_PAYMENT` |
| GET | `/orders` | 200 |
| GET | `/orders/{id}` | 200 / 403 / 404 |
| POST | `/orders/{id}/payments` `{"succeed":true}` | 201 (fake provider) |

Example:

```bash
curl -X POST localhost:8000/cart/items -H 'X-User-Id: 25' -d '{"productId":101,"quantity":2}'
```

**Not built yet** (we add these later): coupons, idempotency keys, cart version / optimistic locking, webhooks, reservation expiry, pagination.

## Known smells (fixed in stage 2+)

Everything works, but this code is written badly on purpose. Each smell is something to fix later, and something to talk about in the interview.

1. **One big file.** Routing, SQL, business rules and JSON output are all mixed together.
2. **SQL built by string concatenation.** This is a SQL injection risk (`$userId` comes straight from a header). Fix it with prepared statements.
3. **Copy-paste.** "Find or create the active cart" appears several times, and so does the error JSON code.
4. **Magic strings.** `'ACTIVE'`, `'PENDING_PAYMENT'` and `'CONFIRMED'` are scattered everywhere. Fix it with enums.
5. **No transaction in checkout.** If it fails halfway, stock is reserved but there's no order.
6. **Race condition on stock (check-then-act).** Two customers can both buy the last laptop. Fix it with an atomic `UPDATE ... WHERE available >= ?`.
7. **No ownership check** on `PATCH` and `DELETE /cart/items/{id}`. Any user can change any cart item.
8. **Fake auth.** The client chooses its own user id.
9. **The client decides if payment succeeded.** Never trust the frontend; use a verified provider webhook.
10. **No order state machine.** The rules about allowed status changes are just `if` checks.
11. **No unique constraint** on `(cart_id, product_id)` and no `CHECK quantity > 0` in the database.
12. **Money as raw ints** with `/ 100` everywhere. There's no `Money` value object.
13. **The 500 handler leaks** internal error messages to the client.
14. **No tests.**
