-- Ajoute la vérification d'e-mail ; les comptes existants sont considérés comme vérifiés.
-- A lancer une seule fois :
-- sqlite3 -bail storage/database.sqlite < sql/migrate/migrate_email_verification.sql
BEGIN;
ALTER TABLE users ADD COLUMN email_verified_at TEXT NULL;
ALTER TABLE users ADD COLUMN pending_email TEXT NULL COLLATE NOCASE;
ALTER TABLE tokens ADD COLUMN type TEXT NOT NULL DEFAULT 'reset' CHECK (type IN ('reset','verify','change'));
UPDATE users SET email_verified_at = CURRENT_TIMESTAMP;
COMMIT;
