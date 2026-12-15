-- Besoin du TP webservice : une commande expose un "montant" stocké (en Ariary).
-- Correspondance TP -> schéma : client = customer_id, montant = amount, statut = status, date_cmd = created_at.
ALTER TABLE orders ADD COLUMN amount INTEGER NOT NULL DEFAULT 0 CHECK (amount >= 0);

-- Reprise de l'existant : montant = somme des lignes.
UPDATE orders SET amount = COALESCE(
  (SELECT SUM(quantity * unit_price) FROM order_lines WHERE order_id = orders.id), 0);
