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
    id      INTEGER PRIMARY KEY, -- from id_sequences
    user_id INTEGER NOT NULL REFERENCES users (id),
    status  TEXT    NOT NULL CHECK (status IN ('ACTIVE', 'CHECKED_OUT'))
);
-- a user can have many old carts, but only ONE active cart
CREATE UNIQUE INDEX idx_one_active_cart ON carts (user_id) WHERE status = 'ACTIVE';

CREATE TABLE cart_items (
    id         INTEGER PRIMARY KEY, -- from id_sequences
    cart_id    INTEGER NOT NULL REFERENCES carts (id),
    product_id INTEGER NOT NULL REFERENCES products (id),
    quantity   INTEGER NOT NULL CHECK (quantity > 0),
    UNIQUE (cart_id, product_id) -- the same product cannot appear twice in one cart
);

CREATE TABLE orders (
    id         INTEGER PRIMARY KEY, -- from id_sequences
    user_id    INTEGER NOT NULL REFERENCES users (id),
    subtotal   INTEGER NOT NULL,
    shipping   INTEGER NOT NULL,
    total      INTEGER NOT NULL,
    status     TEXT    NOT NULL CHECK (status IN ('PENDING_PAYMENT', 'CONFIRMED', 'CANCELLED')),
    created_at TEXT    NOT NULL,
    version    INTEGER NOT NULL DEFAULT 1 -- optimistic locking (tracked by the repository, not the entity)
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
    id         INTEGER PRIMARY KEY, -- from id_sequences
    order_id   INTEGER NOT NULL REFERENCES orders (id),
    amount     INTEGER NOT NULL,
    status     TEXT    NOT NULL CHECK (status IN ('SUCCEEDED', 'FAILED')),
    created_at TEXT    NOT NULL
);

-- ids are handed out BEFORE insert (like PostgreSQL sequences), see IdSequence
CREATE TABLE id_sequences (
    name       TEXT    PRIMARY KEY,
    last_value INTEGER NOT NULL
);
INSERT INTO id_sequences (name, last_value) VALUES ('carts', 0), ('cart_items', 0), ('orders', 0), ('payments', 0);

-- transactional outbox: domain events saved in the same transaction as the change
CREATE TABLE outbox_events (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    event_name   TEXT NOT NULL,
    payload      TEXT NOT NULL, -- JSON
    occurred_at  TEXT NOT NULL,
    published_at TEXT           -- NULL = not yet sent to the message queue
);
CREATE INDEX idx_outbox_unpublished ON outbox_events (published_at, id);

-- demo data
INSERT INTO users (id, name) VALUES (25, 'Anna'), (26, 'Ben');
INSERT INTO products (id, name, price) VALUES
    (101, 'Wireless Mouse', 2500),
    (102, 'Laptop', 99900),
    (103, 'USB-C Cable', 900);
INSERT INTO inventory (product_id, available) VALUES (101, 50), (102, 1), (103, 0);
