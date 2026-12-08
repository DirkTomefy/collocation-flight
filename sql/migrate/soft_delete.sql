PRAGMA foreign_keys = ON;

-- 1 = valide, 0 = non valide ; les clients existants reçoivent la valeur par défaut (1)
ALTER TABLE customers
    ADD COLUMN estValide INTEGER NOT NULL DEFAULT 1 CHECK (estValide IN (0, 1));

UPDATE customers SET estValide = 1 WHERE estValide IS NULL;