PRAGMA foreign_keys = ON;

-- Utilisateurs
INSERT INTO users (id, name, email, password_hash, role, email_verified_at, per_page, failed_attempts, locked_until, created_at) VALUES
  (1, 'Alice Martin',  'alice@example.com',  '$2y$10$placeholderhashalice000000000000000000000000000000', 'admin',       '2026-01-10 09:00:00', 20, 0, NULL,                  '2026-01-10 08:55:00'),
  (2, 'Bob Dupont',    'bob@example.com',    '$2y$10$placeholderhashbob00000000000000000000000000000000', 'user',        '2026-01-11 10:30:00', 10, 0, NULL,                  '2026-01-11 10:25:00'),
  (3, 'Chloé Bernard', 'chloe@example.com',  '$2y$10$placeholderhashchloe0000000000000000000000000000000', 'gestionnaire', '2026-02-01 14:00:00', 15, 0, NULL,                  '2026-02-01 13:50:00'),
  (4, 'David Petit',   'david@example.com',  '$2y$10$placeholderhashdavid0000000000000000000000000000000', 'user',        NULL,                  10, 3, '2026-03-01 12:00:00', '2026-02-15 09:00:00'),
  (5, 'Emma Leroy',    'emma@example.com',   '$2y$10$placeholderhashemma00000000000000000000000000000000', 'visiteur',    NULL,                  10, 0, NULL,                  '2026-03-05 16:20:00');

-- Dépenses
INSERT INTO expenses (id, user_id, title, amount_cents, category, status, spent_on, note, created_at, updated_at, deleted_at) VALUES
  (1, 1, 'Courses Carrefour',      8745,   'courses',  'validee',    '2026-01-05', 'Semaine 1',                 '2026-01-05 18:10:00', NULL,                  NULL),
  (2, 1, 'Loyer janvier',          85000,  'loyer',    'validee',    '2026-01-01', NULL,                        '2026-01-01 08:00:00', NULL,                  NULL),
  (3, 2, 'Facture électricité',    6230,   'factures', 'a_verifier', '2026-01-15', 'Relevé de décembre',        '2026-01-16 11:00:00', NULL,                  NULL),
  (4, 2, 'Courses Lidl',           4515,   'courses',  'contestee',  '2026-02-02', 'Montant à vérifier',        '2026-02-02 19:30:00', '2026-02-03 09:00:00', NULL),
  (5, 3, 'Facture internet',       3999,   'factures', 'validee',    '2026-02-10', NULL,                        '2026-02-10 12:00:00', NULL,                  NULL),
  (6, 3, 'Achat fournitures',      2350,   'autre',    'a_verifier', '2026-02-20', NULL,                        '2026-02-20 15:45:00', NULL,                  NULL),
  (7, 1, 'Loyer février',          85000,  'loyer',    'validee',    '2026-02-01', NULL,                        '2026-02-01 08:00:00', NULL,                  NULL),
  (8, 2, 'Dépense annulée',        1200,   'autre',    'a_verifier', '2026-02-25', 'Doublon, supprimée',        '2026-02-25 10:00:00', '2026-02-25 10:05:00', '2026-02-25 10:05:00');

-- Commentaires
INSERT INTO comments (id, expense_id, user_id, body, created_at) VALUES
  (1, 3, 1, 'Peux-tu vérifier le montant sur la facture ?', '2026-01-17 09:15:00'),
  (2, 3, 2, 'Oui, je regarde ce soir.',                     '2026-01-17 18:40:00'),
  (3, 4, 3, 'Ticket de caisse manquant.',                   '2026-02-03 10:00:00'),
  (4, 6, 1, 'Merci de joindre la facture.',                 '2026-02-21 08:30:00');

-- Historique des dépenses
INSERT INTO expense_history (id, expense_id, user_id, action, details, created_at) VALUES
  (1, 1, 1, 'created',  NULL,                                  '2026-01-05 18:10:00'),
  (2, 1, 1, 'validated', 'status: a_verifier -> validee',      '2026-01-06 09:00:00'),
  (3, 3, 2, 'created',  NULL,                                  '2026-01-16 11:00:00'),
  (4, 4, 2, 'created',  NULL,                                  '2026-02-02 19:30:00'),
  (5, 4, 3, 'contested', 'status: validee -> contestee',       '2026-02-03 10:00:00'),
  (6, 4, 2, 'updated',  'amount_cents: 4150 -> 4515',          '2026-02-03 09:00:00'),
  (7, 8, 2, 'deleted',  NULL,                                  '2026-02-25 10:05:00');