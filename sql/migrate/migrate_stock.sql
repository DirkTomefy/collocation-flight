-- Ajoute le stock des produits et son historique à une base existante.
-- A lancer une seule fois :
-- sqlite3 -bail storage/database.sqlite < sql/migrate/migrate_stock.sql
BEGIN;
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
COMMIT;
