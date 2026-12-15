PRAGMA foreign_keys = OFF;

BEGIN TRANSACTION;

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

COMMIT;

PRAGMA foreign_keys = ON;

-- Vérification
PRAGMA foreign_key_check;