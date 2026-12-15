-- Données de volume, à lancer sur une COPIE de la base après schema.sql et seed.sql.
-- Ajoute 50 000 commandes et leurs lignes (1 à 3 par commande).
PRAGMA foreign_keys = ON;
BEGIN;

CREATE TEMP TABLE volume_start AS SELECT COALESCE(MAX(id), 0) AS id FROM orders;

WITH RECURSIVE n(i) AS (SELECT 1 UNION ALL SELECT i + 1 FROM n WHERE i < 50000)
INSERT INTO orders (customer_id, user_id, status, created_at)
SELECT c.id,
       u.id,
       CASE i % 10 WHEN 0 THEN 'draft' WHEN 1 THEN 'validated' WHEN 2 THEN 'cancelled' ELSE 'delivered' END,
       datetime('now', '-' || (i % 365) || ' days', '-' || (i % 1440) || ' minutes')
FROM n
JOIN (SELECT id, ROW_NUMBER() OVER (ORDER BY id) - 1 AS rang FROM customers) c
  ON c.rang = n.i % (SELECT COUNT(*) FROM customers)
JOIN (SELECT id, ROW_NUMBER() OVER (ORDER BY id) - 1 AS rang FROM users) u
  ON u.rang = n.i % (SELECT COUNT(*) FROM users);

WITH k(n) AS (VALUES (0), (1), (2))
INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT o.id, p.id, 1 + (o.id + k.n) % 5, p.price
FROM orders o
JOIN k ON k.n <= o.id % 3
JOIN (SELECT id, price, ROW_NUMBER() OVER (ORDER BY id) - 1 AS rang FROM products) p
  ON p.rang = (o.id + k.n) % (SELECT COUNT(*) FROM products)
WHERE o.id > (SELECT id FROM volume_start);


-- Montant stocké de chaque commande = somme de ses lignes.
UPDATE orders SET amount = COALESCE(
  (SELECT SUM(quantity * unit_price) FROM order_lines WHERE order_id = orders.id), 0);


DROP TABLE volume_start;
COMMIT;
