PRAGMA foreign_keys = OFF;

BEGIN TRANSACTION;

-- La vue référence orders : sinon le RENAME échoue.
DROP VIEW IF EXISTS customer_order_counts;

CREATE TABLE orders_new (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
  user_id     INTEGER NULL REFERENCES users(id) ON DELETE RESTRICT,
  status      TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','validated','delivered','cancelled')),
  created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TEXT NULL,
  deleted_at  TEXT NULL
);

INSERT INTO orders_new (id, customer_id, user_id, status, created_at, updated_at, deleted_at)
SELECT id, customer_id, user_id, status, created_at, updated_at, deleted_at
FROM orders;

DROP TABLE orders;

ALTER TABLE orders_new RENAME TO orders;

CREATE INDEX idx_orders_customer_id ON orders(customer_id);
CREATE INDEX idx_orders_created_at  ON orders(created_at);

CREATE VIEW customer_order_counts AS
SELECT c.id AS customer_id,
       c.name AS customer_name,
       COUNT(o.id) AS orders_count
FROM customers c
LEFT JOIN orders o ON o.customer_id = c.id AND o.deleted_at IS NULL
GROUP BY c.id, c.name;

COMMIT;

PRAGMA foreign_keys = ON;

-- Vérification
PRAGMA foreign_key_check;