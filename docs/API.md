# API Commandes — documentation

Base : `http://localhost:8000`. Format : JSON (`Content-Type: application/json`). Aucune authentification.

Deux versions coexistent :

- **v1** : dépréciée, retrait le 30 juin 2027.
- **v2** : version à utiliser.

Les exemples ci-dessous sont des appels réels. Les réponses longues sont abrégées par `…`.

## 1. Routes

### v1 — `/api/v1` (dépréciée)

| Verbe | Adresse | Description | Codes de retour |
|-------|---------|-------------|-----------------|
| GET | `/api/v1/commandes` | Liste toutes les commandes | 200 |
| GET | `/api/v1/commandes/{id}` | Lit une commande | 200, 404 |
| POST | `/api/v1/commandes` | Crée une commande | 201 (+ en-tête `Location`), 400 |
| PUT | `/api/v1/commandes/{id}` | Modifie une commande | 200, 400, 404 |
| DELETE | `/api/v1/commandes/{id}` | Supprime une commande | 200, 404 |

### v2 — `/api/v2`

| Verbe | Adresse | Description | Codes de retour |
|-------|---------|-------------|-----------------|
| GET | `/api/v2/commandes` | Liste paginée, filtrable (`?page=`, `?limite=`, `?statut=`) | 200, 400 |
| GET | `/api/v2/commandes/{id}` | Lit une commande | 200, 404 |

Une adresse inconnue (par exemple une version inexistante) renvoie 404.

## 2. Exemples `curl`

Champs d'une commande en v1 : `id`, `customer_id`, `user_id`, `status` (`draft`, `validated`, `delivered`, `cancelled`), `created_at`, `updated_at`, `deleted_at`, `amount` (en Ariary).
En écriture, la v1 accepte aussi les noms `client`, `montant`, `statut` et `date_cmd`.

### GET /api/v1/commandes

```bash
curl -i http://localhost:8000/api/v1/commandes
```

```
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"

[{"id":2,"customer_id":11,"user_id":4,"status":"delivered","created_at":"2026-10-12 11:58:00","updated_at":null,"deleted_at":null,"amount":18000}, …]
```

### GET /api/v1/commandes/{id}

```bash
curl -i http://localhost:8000/api/v1/commandes/2
```

```
HTTP/1.1 200 OK

{"id":2,"customer_id":11,"user_id":4,"status":"delivered","created_at":"2026-10-12 11:58:00","updated_at":null,"deleted_at":null,"amount":18000}
```

Identifiant inexistant :

```bash
curl -i http://localhost:8000/api/v1/commandes/99999
```

```
HTTP/1.1 404 Not Found

{"erreur":"Commande introuvable"}
```

### POST /api/v1/commandes

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":1,"montant":15000,"statut":"draft","date_cmd":"2026-12-15"}'
```

```
HTTP/1.1 201 Created
Location: /api/v1/commandes/33

{"id":33,"customer_id":1,"user_id":null,"status":"draft","created_at":"2026-12-15","updated_at":null,"deleted_at":null,"amount":15000}
```

Données invalides :

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" -d '{"client":"","montant":-5}'
```

```
HTTP/1.1 400 Bad Request

{"erreur":"client : entier supérieur ou égal à 1 attendu ; montant : entier positif ou nul attendu"}
```

### PUT /api/v1/commandes/{id}

Seuls les champs envoyés sont modifiés.

```bash
curl -i -X PUT http://localhost:8000/api/v1/commandes/2 \
  -H "Content-Type: application/json" \
  -d '{"montant":18000,"statut":"validated"}'
```

```
HTTP/1.1 200 OK

{"message":"Modification avec succès"}
```

Identifiant inexistant :

```
HTTP/1.1 404 Not Found

{"erreur":"Modification non effectuée"}
```

### DELETE /api/v1/commandes/{id}

```bash
curl -i -X DELETE http://localhost:8000/api/v1/commandes/3
```

```
HTTP/1.1 200 OK

{"message":"Suppression avec succès"}
```

Identifiant inexistant :

```
HTTP/1.1 404 Not Found

{"erreur":"Ressource non trouvée"}
```

### GET /api/v2/commandes

Paramètres facultatifs : `page` (défaut 1), `limite` (défaut 10, maximum 100), `statut` (`draft`, `validated`, `delivered`, `cancelled`).

```bash
curl -i "http://localhost:8000/api/v2/commandes?page=1&limite=2&statut=delivered"
```

```
HTTP/1.1 200 OK

{"data":[{"id":30,"client":"Rakoto","montant":{"valeur":6000,"devise":"MGA"},"statut":"delivered","date_commande":"2026-12-07 11:30:00"},{"id":29,"client":"Randria","montant":{"valeur":195000,"devise":"MGA"},"statut":"delivered","date_commande":"2026-12-05 11:31:00"}],"meta":{"page":1,"limite":2,"total":24}}
```

Paramètre invalide :

```bash
curl -i "http://localhost:8000/api/v2/commandes?limite=500"
```

```
HTTP/1.1 400 Bad Request

{"erreur":{"code":"VALIDATION","message":"Paramètres invalides.","champs":{"limite":"limite doit être un entier entre 1 et 100."}}}
```

### GET /api/v2/commandes/{id}

```bash
curl -i http://localhost:8000/api/v2/commandes/30
```

```
HTTP/1.1 200 OK

{"data":{"id":30,"client":"Rakoto","montant":{"valeur":6000,"devise":"MGA"},"statut":"delivered","date_commande":"2026-12-07 11:30:00"}}
```

Identifiant inexistant :

```
HTTP/1.1 404 Not Found

{"erreur":{"code":"NON_TROUVE","message":"Commande introuvable."}}
```

## 3. Différences entre v1 et v2

| # | Changement | v1 | v2 |
|---|------------|----|----|
| 1 | Enveloppe de la réponse | `[ {...}, {...} ]` | `{ "data": [...], "meta": {...} }` |
| 2 | Nom du champ date | `created_at` (`date_cmd` accepté en entrée) | `date_commande` |
| 3 | Forme du montant | `amount: 15000` | `montant: { "valeur": 15000, "devise": "MGA" }` |
| 4 | Pagination | aucune | `?page=1&limite=10` + `meta` |
| 5 | Filtre | aucun | `?statut=delivered` |
| 6 | Format d'erreur | `{ "erreur": "..." }` | `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }` |
| 7 | Client | `customer_id` (numéro) | `client` (nom du client) |

## 4. Calendrier

| Date | Événement |
|------|-----------|
| 15 décembre 2026 | Publication de la v2. La v1 est dépréciée : ses réponses portent les en-têtes `Deprecation: true`, `Sunset` et `Link`. |
| 30 juin 2027 (23:59:59 GMT) | Retrait de la v1 (`Sunset`). |

## 5. Migrer un client de la v1 vers la v2

1. Remplacez `/api/v1` par `/api/v2` dans vos adresses.
2. Lisez les résultats dans `data` ; la pagination est dans `meta` (`page`, `limite`, `total`).
3. Lisez `montant.valeur` à la place de `amount`, et `date_commande` à la place de `created_at`.
4. Lisez le nom du client dans `client` ; la v2 ne renvoie plus `customer_id`.
5. Lisez les erreurs dans `erreur.code`, `erreur.message` et `erreur.champs`.
