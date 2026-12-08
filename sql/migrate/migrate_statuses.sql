-- Remplace les anciens statuts des commandes par ceux du niveau 2.
-- en_cours -> draft, livree et payee -> delivered, annulee -> cancelled
-- Sauvegarder la base avant, puis : sqlite3 -bail storage/database.sqlite < sql/migrate/migrate_statuses.sql
-- Les clés étrangères restent coupées : sinon DROP TABLE orders effacerait les lignes (CASCADE).
PRAGMA foreign_keys = OFF;
BEGIN;

CREATE TABLE orders_new (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
  user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  status      TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','validated','delivered','cancelled')),
  created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TEXT NULL
);

INSERT INTO orders_new (id, customer_id, user_id, status, created_at, updated_at)
SELECT id, customer_id, user_id,
       CASE status
         WHEN 'en_cours' THEN 'draft'
         WHEN 'livree'   THEN 'delivered'
         WHEN 'payee'    THEN 'delivered'
         WHEN 'annulee'  THEN 'cancelled'
         ELSE status
       END,
       created_at, updated_at
FROM orders;

DROP TABLE orders;
ALTER TABLE orders_new RENAME TO orders;
CREATE INDEX idx_orders_customer_id ON orders(customer_id);
CREATE INDEX idx_orders_created_at  ON orders(created_at);

COMMIT;
PRAGMA foreign_keys = ON;
PRAGMA foreign_key_check;
