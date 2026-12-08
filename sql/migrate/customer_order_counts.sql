-- Ajoute à une base existante la vue utilisée par la fiche d'un colocataire.
-- sqlite3 -bail storage/database.sqlite < sql/migrate/customer_order_counts.sql
CREATE VIEW IF NOT EXISTS customer_order_counts AS
SELECT c.id AS customer_id,
       c.name AS customer_name,
       COUNT(o.id) AS orders_count
FROM customers c
LEFT JOIN orders o ON o.customer_id = c.id
GROUP BY c.id, c.name;
