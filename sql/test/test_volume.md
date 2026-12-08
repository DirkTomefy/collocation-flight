# Test de volume des listes

Date : 08-12-2026

## Données

50 030 commandes et 100 061 lignes : `sql/schema.sql`, `sql/seed.sql`, puis `sql/test/seed_volume.sql`.

## Conditions

Serveur PHP intégré (PHP 8.5.13) en local, compte administrateur. Temps de réponse mesuré avec `curl`, médiane de 5 essais.

## Résultats

| Page | Adresse | Temps |
|---|---|---|
| Liste | `/orders` | 51 ms |
| Page 2500 | `/orders?page=2500` | 84 ms |
| Tri par montant | `/orders?sort=total` | 49 ms |
| Tri par colocataire | `/orders?sort=customer&direction=asc` | 50 ms |
| Filtre `delivered` (35 026 résultats) | `/orders?status=delivered` | 43 ms |
| Filtre sur novembre 2026 | `/orders?date_from=2026-11-01&date_to=2026-11-30` | 17 ms |
| Recherche par nom | `/orders?q=Rakoto` | 16 ms |
| Recherche par numéro | `/orders?q=12345` | 10 ms |
| Détail d'une commande | `/orders/25000` | 8 ms |

Toutes les réponses sont en HTTP 200, sans erreur serveur.

## Limites

- La liste des produits n'est pas mesurée : elle n'existe pas encore.
- Les colocataires restent au nombre de 15 : `/customers` n'est pas testée en volume.

## Refaire le test

À lancer sur une copie du projet : `seed_volume.sql` ajoute 50 000 commandes.

```bash
rm -f storage/database.sqlite
sqlite3 -bail storage/database.sqlite < sql/schema.sql
sqlite3 -bail storage/database.sqlite < sql/seed.sql
sqlite3 -bail storage/database.sqlite < sql/test/seed_volume.sql
php -S localhost:8000 -t public
```
