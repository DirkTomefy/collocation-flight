PRAGMA foreign_keys = ON;

CREATE TABLE users (
  id              INTEGER PRIMARY KEY AUTOINCREMENT,
  name            TEXT NOT NULL,
  email           TEXT NOT NULL UNIQUE COLLATE NOCASE,
  password_hash   TEXT NOT NULL,
  role            TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user','gestionnaire','admin')),
  failed_attempts INTEGER NOT NULL DEFAULT 0,
  locked_until    TEXT NULL,
  email_verified_at TEXT NULL,
  pending_email   TEXT NULL COLLATE NOCASE,
  created_at      TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE customers (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  name       TEXT NOT NULL,
  phone      TEXT NULL,
  address    TEXT NULL,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT NULL,
  deleted_at TEXT NULL
);
CREATE INDEX idx_customers_name ON customers(name);

CREATE TABLE categories (
  id   INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL UNIQUE
);

CREATE TABLE products (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
  name        TEXT NOT NULL UNIQUE,
  price       INTEGER NOT NULL CHECK (price > 0),
  available   INTEGER NOT NULL DEFAULT 1 CHECK (available IN (0,1)),
  created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at  TEXT NULL
);
CREATE INDEX idx_products_category_id ON products(category_id);

CREATE TABLE orders (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
  user_id     INTEGER NULL REFERENCES users(id) ON DELETE RESTRICT,
  amount      INTEGER NOT NULL DEFAULT 0 CHECK (amount >= 0),
  status      TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','validated','delivered','cancelled')),
  created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TEXT NULL,
  deleted_at  TEXT NULL
);

CREATE INDEX idx_orders_customer_id ON orders(customer_id);
CREATE INDEX idx_orders_created_at  ON orders(created_at);

CREATE TABLE order_lines (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id   INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
  product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
  quantity   INTEGER NOT NULL CHECK (quantity > 0),
  unit_price INTEGER NOT NULL CHECK (unit_price > 0)
);
CREATE INDEX idx_order_lines_order_id   ON order_lines(order_id);
CREATE INDEX idx_order_lines_product_id ON order_lines(product_id);

DROP VIEW IF EXISTS customer_order_counts;

CREATE VIEW customer_order_counts AS
SELECT c.id AS customer_id,
       c.name AS customer_name,
       COUNT(o.id) AS orders_count
FROM customers c
LEFT JOIN orders o ON o.customer_id = c.id AND o.deleted_at IS NULL
GROUP BY c.id, c.name;

CREATE TABLE tokens (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  token_hash TEXT NOT NULL UNIQUE,
  type       TEXT NOT NULL DEFAULT 'reset' CHECK (type IN ('reset','verify','change')),
  expires_at TEXT NOT NULL,
  used_at    TEXT NULL,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_tokens_user_id ON tokens(user_id);

CREATE TABLE reset_requests (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  email        TEXT NOT NULL,
  requested_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_reset_requests_email ON reset_requests(email, requested_at);

CREATE TABLE verification_requests (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  email        TEXT NOT NULL,
  requested_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_verification_requests_email ON verification_requests(email, requested_at);


ALTER TABLE products
    ADD COLUMN stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0);


CREATE TABLE stock_movements (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  product_id   INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
  user_id      INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
  delta        INTEGER NOT NULL CHECK (delta <> 0),
  stock_before INTEGER NOT NULL CHECK (stock_before >= 0),
  stock_after  INTEGER NOT NULL CHECK (stock_after >= 0),
  reason       TEXT NOT NULL DEFAULT 'Ajustement',
  created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (stock_after = stock_before + delta)
);
CREATE INDEX idx_stock_movements_product ON stock_movements(product_id, created_at);

CREATE TABLE audit_logs (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id     INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
  action      TEXT NOT NULL,
  target_type TEXT NULL,
  target_id   INTEGER NULL,
  details     TEXT NULL,
  created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_audit_logs_created_at ON audit_logs(created_at);
CREATE INDEX idx_audit_logs_action ON audit_logs(action);
CREATE INDEX idx_audit_logs_user_id ON audit_logs(user_id);
