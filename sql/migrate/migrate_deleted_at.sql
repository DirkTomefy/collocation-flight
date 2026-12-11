-- Ajoute deleted_at aux colocataires, produits et commandes ; remplace estValide.
-- A lancer une seule fois, après une copie de la base :
-- sqlite3 -bail storage/database.sqlite < sql/migrate/migrate_deleted_at.sql
BEGIN;
ALTER TABLE customers ADD COLUMN deleted_at TEXT NULL;
ALTER TABLE products ADD COLUMN deleted_at TEXT NULL;
ALTER TABLE orders ADD COLUMN deleted_at TEXT NULL;
UPDATE customers SET deleted_at = COALESCE(updated_at, CURRENT_TIMESTAMP) WHERE estValide = 0;
DROP VIEW IF EXISTS customer_order_counts;
ALTER TABLE customers DROP COLUMN estValide;
CREATE VIEW customer_order_counts AS
SELECT c.id AS customer_id,
       c.name AS customer_name,
       COUNT(o.id) AS orders_count
FROM customers c
LEFT JOIN orders o ON o.customer_id = c.id AND o.deleted_at IS NULL
GROUP BY c.id, c.name;
COMMIT;
