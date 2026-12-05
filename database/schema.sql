-- Tables + demo data. Loaded automatically by App\Database\Database
-- the first time the app runs against an empty SQLite file.
-- Money is stored as integer cents.

CREATE TABLE users (
    id   INTEGER PRIMARY KEY,
    name TEXT    NOT NULL
);

CREATE TABLE products (
    id    INTEGER PRIMARY KEY,
    name  TEXT    NOT NULL,
    price INTEGER NOT NULL CHECK (price >= 0)
);

CREATE TABLE inventory (
    product_id INTEGER PRIMARY KEY REFERENCES products (id),
    available  INTEGER NOT NULL CHECK (available >= 0), -- last line of defence against overselling
    reserved   INTEGER NOT NULL DEFAULT 0 CHECK (reserved >= 0),
    sold       INTEGER NOT NULL DEFAULT 0 CHECK (sold >= 0),
    version    INTEGER NOT NULL DEFAULT 1 -- optimistic locking
);

CREATE TABLE carts (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users (id),
    status  TEXT    NOT NULL CHECK (status IN ('ACTIVE', 'CHECKED_OUT'))
);
-- a user can have many old carts, but only ONE active cart
CREATE UNIQUE INDEX idx_one_active_cart ON carts (user_id) WHERE status = 'ACTIVE';

CREATE TABLE cart_items (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    cart_id    INTEGER NOT NULL REFERENCES carts (id),
    product_id INTEGER NOT NULL REFERENCES products (id),
    quantity   INTEGER NOT NULL CHECK (quantity > 0),
    UNIQUE (cart_id, product_id) -- the same product cannot appear twice in one cart
);

CREATE TABLE orders (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users (id),
    subtotal   INTEGER NOT NULL,
    shipping   INTEGER NOT NULL,
    total      INTEGER NOT NULL,
    status     TEXT    NOT NULL CHECK (status IN ('PENDING_PAYMENT', 'CONFIRMED', 'CANCELLED')),
    created_at TEXT    NOT NULL,
    version    INTEGER NOT NULL DEFAULT 1 -- optimistic locking
);
CREATE INDEX idx_orders_user ON orders (user_id, created_at);

CREATE TABLE order_items (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id     INTEGER NOT NULL REFERENCES orders (id),
    product_id   INTEGER NOT NULL REFERENCES products (id),
    product_name TEXT    NOT NULL, -- snapshot at purchase time
    unit_price   INTEGER NOT NULL, -- snapshot at purchase time
    quantity     INTEGER NOT NULL CHECK (quantity > 0)
);

CREATE TABLE payments (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id   INTEGER NOT NULL REFERENCES orders (id),
    amount     INTEGER NOT NULL,
    status     TEXT    NOT NULL CHECK (status IN ('SUCCEEDED', 'FAILED')),
    created_at TEXT    NOT NULL
);

-- demo data
INSERT INTO users (id, name) VALUES (25, 'Anna'), (26, 'Ben');
INSERT INTO products (id, name, price) VALUES
    (101, 'Wireless Mouse', 2500),
    (102, 'Laptop', 99900),
    (103, 'USB-C Cable', 900);
INSERT INTO inventory (product_id, available) VALUES (101, 50), (102, 1), (103, 0);
