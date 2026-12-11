-- Ajoute la table reset_requests à une base existante, sans toucher aux autres tables.
-- sqlite3 -bail storage/database.sqlite < sql/migrate/migrate_reset_requests.sql
CREATE TABLE IF NOT EXISTS reset_requests (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  email        TEXT NOT NULL,
  requested_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_reset_requests_email ON reset_requests(email, requested_at);
