#!/bin/bash
BASE=http://localhost:8000/api/v1

# Liste des commandes
curl -s $BASE/commandes            > /tmp/v1_liste.json

# Une commande existante
curl -s $BASE/commandes/1          > /tmp/v1_une.json

# Commande inexistante (404)
curl -s $BASE/commandes/99999      > /tmp/v1_404.json

# Route inconnue (404 JSON)
curl -s $BASE/inconnu              > /tmp/v1_route_inconnue.json

# Création (201)
curl -s -X POST $BASE/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":1,"montant":15000,"statut":"draft","date_cmd":"2026-12-15"}' > /tmp/v1_creation.json

# Création invalide (422)
curl -s -X POST $BASE/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"","montant":-5}' > /tmp/v1_validation.json

# Modification (200)
curl -s -X PUT $BASE/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"client":1,"montant":18000,"statut":"validated","date_cmd":"2026-12-15"}' > /tmp/v1_modification.json

# Modification d'une commande inexistante (404)
curl -s -X PUT $BASE/commandes/99999 \
  -H "Content-Type: application/json" \
  -d '{"client":1,"montant":18000,"statut":"validated","date_cmd":"2026-12-15"}' > /tmp/v1_modification_404.json

# Modification invalide (422)
curl -s -X PUT $BASE/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"client":"","montant":-5}' > /tmp/v1_modification_validation.json

# Suppression (200)
curl -s -X DELETE $BASE/commandes/1 > /tmp/v1_suppression.json

# Suppression d'une commande inexistante (404)
curl -s -X DELETE $BASE/commandes/99999 > /tmp/v1_suppression_404.json