-- Ajoute le suivi des renvois de vérification à une base existante.
-- sqlite3 -bail storage/database.sqlite < sql/migrate/migrate_verification_requests.sql
CREATE TABLE IF NOT EXISTS verification_requests (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  email        TEXT NOT NULL,
  requested_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_verification_requests_email ON verification_requests(email, requested_at);
