#!/bin/bash
BASE=http://localhost:8000/api/v2

# Liste des commandes (200)
curl -s $BASE/commandes            > /tmp/v2_liste.json

# Pagination
curl -s "$BASE/commandes?page=1&limite=5" > /tmp/v2_pagination.json

# Filtre par statut
curl -s "$BASE/commandes?statut=draft"    > /tmp/v2_filtre.json

# Paramètres invalides (400)
curl -s "$BASE/commandes?page=0&limite=500&statut=payee" > /tmp/v2_params_invalides.json

# Une commande existante (200)
curl -s $BASE/commandes/1          > /tmp/v2_une.json

# Commande inexistante (404)
curl -s $BASE/commandes/99999      > /tmp/v2_404.json

# Route inconnue (404 JSON)
curl -s $BASE/inconnu              > /tmp/v2_route_inconnue.json

# Création (201)
curl -s -X POST $BASE/commandes \
  -H "Content-Type: application/json" \
  -d '{"customer_id":1,"montant":{"valeur":15000,"devise":"MGA"},"statut":"draft","date_commande":"2026-12-15"}' > /tmp/v2_creation.json

# Création invalide (400)
curl -s -X POST $BASE/commandes \
  -H "Content-Type: application/json" \
  -d '{"montant":15000,"statut":"payee","date_commande":"2026-02-30"}' > /tmp/v2_validation.json

# Modification (200)
curl -s -X PUT $BASE/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"montant":{"valeur":18000,"devise":"MGA"},"statut":"validated"}' > /tmp/v2_modification.json

# Modification d'une commande inexistante (404)
curl -s -X PUT $BASE/commandes/99999 \
  -H "Content-Type: application/json" \
  -d '{"statut":"validated"}' > /tmp/v2_modification_404.json

# Modification invalide (400)
curl -s -X PUT $BASE/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"montant":-5,"statut":"payee"}' > /tmp/v2_modification_validation.json

# Suppression (204, fichier vide)
curl -s -X DELETE $BASE/commandes/1 > /tmp/v2_suppression.json

# Suppression d'une commande déjà supprimée ou inexistante (404)
curl -s -X DELETE $BASE/commandes/99999 > /tmp/v2_suppression_404.json