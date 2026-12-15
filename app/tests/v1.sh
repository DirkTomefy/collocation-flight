#!/bin/bash
BASE=http://localhost:8000/api/v1

# Liste des commandes
curl -s $BASE/commandes; echo

# Une commande existante
curl -s $BASE/commandes/1; echo

# Commande inexistante (404)
curl -s $BASE/commandes/99999; echo

# Route inconnue (404 JSON)
curl -s $BASE/inconnu; echo

# Création (201)
curl -s -X POST $BASE/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":1,"montant":15000,"statut":"draft","date_cmd":"2026-12-15"}'; echo

# Création invalide (422)
curl -s -X POST $BASE/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"","montant":-5}'; echo

# Modification (200)
curl -s -X PUT $BASE/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"client":1,"montant":18000,"statut":"validated","date_cmd":"2026-12-15"}'; echo

# Modification d'une commande inexistante (404)
curl -s -X PUT $BASE/commandes/99999 \
  -H "Content-Type: application/json" \
  -d '{"client":1,"montant":18000,"statut":"validated","date_cmd":"2026-12-15"}'; echo

# Modification invalide (422)
curl -s -X PUT $BASE/commandes/1 \
  -H "Content-Type: application/json" \
  -d '{"client":"","montant":-5}'; echo

# Suppression (200)
curl -s -X DELETE $BASE/commandes/1; echo

# Suppression d'une commande inexistante (404)
curl -s -X DELETE $BASE/commandes/99999; echo