-- =============================================================
-- Données de démonstration (développement seulement)
-- À exécuter après schema.sql
-- =============================================================
PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- Comptes de démonstration
-- E-mail             Mot de passe   Rôle
-- admin@coloc.mg     coloc123       admin
-- gestion@coloc.mg   coloc123       gestionnaire
-- membre1@coloc.mg   coloc123       user
-- membre2@coloc.mg   coloc123       user
-- Hachages générés avec password_hash($mdp, PASSWORD_BCRYPT, ['cost' => 12]) : un sel différent par compte
INSERT INTO users (id, name, email, password_hash, role, email_verified_at) VALUES
  (1, 'Admin',       'admin@coloc.mg',   '$2y$12$Ae6qxfGJ0uzT1gqL7nVO/uNGRH59m2X5GeUF9WZeQoxQC/JfxnHqi', 'admin', CURRENT_TIMESTAMP),
  (2, 'Gestionnaire', 'gestion@coloc.mg', '$2y$12$mp6XWTQz13B6DAelMLBO6OfrdggJ7hekfGCSoSdM5VjUpZJu.Typ.', 'gestionnaire', CURRENT_TIMESTAMP),
  (3, 'Membre 1',    'membre1@coloc.mg', '$2y$12$/YH/egjMOSsKlSjVjpEVXONWPIi2ngxn/qZHYlfpI13uxXCjA/x42', 'user', CURRENT_TIMESTAMP),
  (4, 'Membre 2',    'membre2@coloc.mg', '$2y$12$.8nhpmr7xyrs1290sc2OiOBIt9g5.XYkyjHVkwubw15VnUNNYI/bu', 'user', CURRENT_TIMESTAMP);

-- Clients
INSERT INTO customers (id, name, phone, address) VALUES
  (1,  'Rakoto',   '034 00 000 01', 'Antananarivo'),
  (2,  'Rabe',     '034 00 000 02', 'Antananarivo'),
  (3,  'Rasoa',    '034 00 000 03', 'Antananarivo'),
  (4,  'Randria',  '034 00 000 04', 'Antananarivo'),
  (5,  'Ravao',    '034 00 000 05', 'Antananarivo'),
  (6,  'Rajaona',  '034 00 000 06', 'Antananarivo'),
  (7,  'Razafy',   '034 00 000 07', 'Antananarivo'),
  (8,  'Ranaivo',  '034 00 000 08', 'Antananarivo'),
  (9,  'Rahary',   '034 00 000 09', 'Antananarivo'),
  (10, 'Rivo',     '034 00 000 10', 'Antananarivo'),
  (11, 'Hery',     '034 00 000 11', 'Antananarivo'),
  (12, 'Lalaina',  '034 00 000 12', 'Antananarivo'),
  (13, 'Mialy',    '034 00 000 13', 'Antananarivo'),
  (14, 'Tojo',     '034 00 000 14', 'Antananarivo'),
  (15, 'Fara',     '034 00 000 15', 'Antananarivo');

-- Catégories
INSERT INTO categories (id, name) VALUES
  (1, 'Alimentation'),
  (2, 'Entretien'),
  (3, 'Charges');

-- Produits
INSERT INTO products (id, category_id, name, price, stock) VALUES
  (1,  1, 'Riz (1 kg)',              3000, 40),
  (2,  1, 'Huile (1 L)',             9000, 12),
  (3,  1, 'Sucre (1 kg)',            4000, 25),
  (4,  1, 'Café (250 g)',            6000,  3),
  (5,  2, 'Savon',                   1500, 30),
  (6,  2, 'Lessive',                 5000,  8),
  (7,  2, 'Éponge',                   800, 15),
  (8,  3, 'Électricité (recharge)', 20000,  5),
  (9,  3, 'Eau (facture)',          15000,  2),
  (10, 3, 'Internet (mois)',        60000,  1);

-- Commandes
INSERT INTO orders (id, customer_id, user_id, status, created_at) VALUES
  (1,  3,  3, 'delivered', '2026-10-10 11:59:00'),
  (2,  11, 4, 'delivered', '2026-10-12 11:58:00'),
  (3,  1,  4, 'delivered', '2026-10-14 11:57:00'),
  (4,  5,  3, 'delivered', '2026-10-16 11:56:00'),
  (5,  9,  3, 'delivered', '2026-10-18 11:55:00'),
  (6,  9,  3, 'delivered', '2026-10-20 11:54:00'),
  (7,  4,  3, 'delivered', '2026-10-22 11:53:00'),
  (8,  11, 3, 'delivered', '2026-10-24 11:52:00'),
  (9,  12, 4, 'delivered', '2026-10-26 11:51:00'),
  (10, 8,  4, 'delivered', '2026-10-28 11:50:00'),
  (11, 11, 3, 'cancelled', '2026-10-30 11:49:00'),
  (12, 11, 3, 'delivered', '2026-11-01 11:48:00'),
  (13, 6,  4, 'delivered', '2026-11-03 11:47:00'),
  (14, 10, 4, 'delivered', '2026-11-05 11:46:00'),
  (15, 9,  3, 'delivered', '2026-11-07 11:45:00'),
  (16, 8,  4, 'delivered', '2026-11-09 11:44:00'),
  (17, 9,  3, 'delivered', '2026-11-11 11:43:00'),
  (18, 9,  3, 'delivered', '2026-11-13 11:42:00'),
  (19, 9,  4, 'delivered', '2026-11-15 11:41:00'),
  (20, 3,  3, 'delivered', '2026-11-17 11:40:00'),
  (21, 1,  3, 'delivered', '2026-11-19 11:39:00'),
  (22, 1,  4, 'cancelled', '2026-11-21 11:38:00'),
  (23, 10, 3, 'delivered', '2026-11-23 11:37:00'),
  (24, 5,  3, 'delivered', '2026-11-25 11:36:00'),
  (25, 8,  3, 'delivered', '2026-11-27 11:35:00'),
  (26, 6,  4, 'delivered', '2026-11-29 11:34:00'),
  (27, 12, 3, 'delivered', '2026-12-01 11:33:00'),
  (28, 12, 3, 'draft',     '2026-12-03 11:32:00'),
  (29, 4,  3, 'delivered', '2026-12-05 11:31:00'),
  (30, 1,  4, 'validated', '2026-12-07 11:30:00');

-- Lignes de commande (unit_price = prix du produit au moment de la commande)
INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES
  (1, 2, 2, 9000),
  (1, 8, 2, 20000),
  (2, 2, 2, 9000),
  (3, 10, 3, 60000),
  (3, 1, 2, 3000),
  (4, 2, 1, 9000),
  (4, 6, 1, 5000),
  (4, 1, 3, 3000),
  (5, 4, 3, 6000),
  (5, 7, 1, 800),
  (6, 8, 1, 20000),
  (6, 9, 2, 15000),
  (7, 5, 2, 1500),
  (7, 1, 3, 3000),
  (8, 5, 1, 1500),
  (9, 9, 2, 15000),
  (9, 7, 2, 800),
  (9, 4, 3, 6000),
  (10, 1, 3, 3000),
  (10, 8, 2, 20000),
  (10, 4, 2, 6000),
  (11, 9, 1, 15000),
  (11, 6, 2, 5000),
  (12, 9, 2, 15000),
  (13, 1, 2, 3000),
  (13, 8, 3, 20000),
  (13, 10, 3, 60000),
  (14, 3, 1, 4000),
  (14, 10, 1, 60000),
  (14, 4, 3, 6000),
  (15, 9, 3, 15000),
  (15, 6, 2, 5000),
  (16, 9, 3, 15000),
  (16, 1, 3, 3000),
  (16, 7, 1, 800),
  (17, 1, 2, 3000),
  (17, 8, 3, 20000),
  (18, 7, 2, 800),
  (18, 8, 2, 20000),
  (18, 6, 1, 5000),
  (19, 10, 1, 60000),
  (19, 1, 3, 3000),
  (20, 9, 2, 15000),
  (21, 1, 2, 3000),
  (22, 5, 1, 1500),
  (23, 5, 1, 1500),
  (23, 2, 1, 9000),
  (24, 5, 3, 1500),
  (24, 10, 2, 60000),
  (24, 8, 2, 20000),
  (25, 5, 2, 1500),
  (26, 5, 1, 1500),
  (27, 7, 1, 800),
  (27, 1, 2, 3000),
  (27, 4, 1, 6000),
  (28, 9, 3, 15000),
  (28, 7, 1, 800),
  (29, 10, 3, 60000),
  (29, 6, 3, 5000),
  (30, 4, 1, 6000);

-- Montant stocké de chaque commande = somme de ses lignes.
UPDATE orders SET amount = COALESCE(
  (SELECT SUM(quantity * unit_price) FROM order_lines WHERE order_id = orders.id), 0);

COMMIT;
