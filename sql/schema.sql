-- Schéma SQLite de la colocation (customers = colocataires)
-- Import : sqlite3 storage/database.sqlite < sql/schema.sql
-- Conventions : énumérations en TEXT + CHECK, dates en TEXT ('YYYY-MM-DD HH:MM:SS'),
--               montants en ariary entiers (INTEGER).
-- Les clés étrangères ne sont actives que si chaque connexion exécute PRAGMA foreign_keys = ON.

PRAGMA foreign_keys = ON;

CREATE TABLE users (
  id              INTEGER PRIMARY KEY AUTOINCREMENT,
  name            TEXT NOT NULL,
  email           TEXT NOT NULL UNIQUE COLLATE NOCASE,
  password_hash   TEXT NOT NULL,
  role            TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user','gestionnaire','admin')),
  failed_attempts INTEGER NOT NULL DEFAULT 0,
  locked_until    TEXT NULL,
  created_at      TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE customers (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  name       TEXT NOT NULL,
  phone      TEXT NULL,
  address    TEXT NULL,
  created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT NULL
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
  created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_products_category_id ON products(category_id);

CREATE TABLE orders (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
  user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,  -- membre qui saisit
  status      TEXT NOT NULL DEFAULT 'en_cours' CHECK (status IN ('en_cours','livree','payee','annulee')),
  created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TEXT NULL
);
CREATE INDEX idx_orders_customer_id ON orders(customer_id);
CREATE INDEX idx_orders_created_at  ON orders(created_at);

CREATE TABLE order_lines (
  id         INTEGER PRIMARY KEY AUTOINCREMENT,
  order_id   INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
  product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
  quantity   INTEGER NOT NULL CHECK (quantity > 0),
  unit_price INTEGER NOT NULL CHECK (unit_price > 0)  -- prix au moment de la commande
);
CREATE INDEX idx_order_lines_order_id   ON order_lines(order_id);
CREATE INDEX idx_order_lines_product_id ON order_lines(product_id);
