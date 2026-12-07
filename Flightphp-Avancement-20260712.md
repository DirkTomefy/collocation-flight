# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | DirkTomefy |
| ETU 1 (numéro étudiant du membre 1) | 3948 |
| Membre 2 (nom, prénom) | Tsimbina |
| ETU 2 (numéro étudiant du membre 2) | 3911 |
| Contexte choisi (gargote, papeterie, autre) | Collocation |
| Nom du projet | CollocationFlight |
| Adresse du dépôt Git | https://github.com/DirkTomefy/collocation-flight |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07-12-2026 |
| 2 | Environnement installé | Terminé | 07-12-2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07-12-2026 |
| 4 | Cahier des charges lu et note de recherche commencée | En cours | 07-12-2026 (prévu) |
| 5 | Modèle de données et base SQLite | Terminé | 07-12-2026 |
| 6 | Première entité de bout en bout (clients) | À faire | 07-12-2026 (prévu) |
| 7 | Authentification et rôles | En cours | 08-12-2026 (prévu) |
| 8 | Maquettes et retours visuels | À faire | 08-12-2026 (prévu) |
| 9 | Jalon de fin de séance | À faire | 08-12-2026 (prévu) |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …
ETU 3948: nom projet,depot
ETU 3911:.gitignore,regles de travail
Tous les deux: Contexte
**Difficultés rencontrées :** Aucun 

---

## Étape 2 : Environnement

- [X] PHP installé (version : 8.5.13)
- [X] Composer installé (version : 2.11.3)
- [X] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [X] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** Diferrence de version entre Membre1 avant (8.2.10) mais on a upgrader celle du Membre 2

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

1. **Navigateur** : il envoie une requête HTTP (exemple : `GET /hello`) au serveur PHP, qui exécute `public/index.php`
2. **Route** : Flight compare la méthode et l'URL aux routes de `app/config/routes.php`, puis appelle le contrôleur associé 
3. **Réponse** : le contrôleur passe ses données à une vue qui produit le HTML ; Flight le renvoie avec un code de statut (200, ou 404 si aucune route ne correspond) et le navigateur affiche la page.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [ ] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir la page d'accueil | Oui | Oui | Oui | Oui |
| S'inscrire, se connecter, réinitialiser un mot de passe oublié | Oui | Non | Non | Non |
| Se déconnecter, modifier son profil et son mot de passe | Non | Oui | Oui | Oui |
| Consulter les colocataires, les produits et les commandes | Non | Oui | Oui | Oui |
| Créer et modifier un colocataire | Non | Oui | Oui | Oui |
| Supprimer un colocataire | Non | Non | Oui | Oui |
| Créer, modifier, supprimer un produit | Non | Non | Oui | Oui |
| Créer une commande | Non | Oui | Oui | Oui |
| Changer le statut d'une commande | Non | Les siennes | Toutes | Toutes |
| Supprimer une commande | Non | Non | Oui | Oui |
| Consulter le tableau de bord | Non | Non | Oui | Oui |
| Consulter l'historique, gérer la corbeille | Non | Non | Oui | Oui |
| Gérer les comptes et les rôles, consulter le journal | Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| … | … | … |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

- Entités : `users`, `customers`, `categories`, `products`, `orders`, `order_lines`.
- Clés : `id` entier auto-incrémenté ; `orders` désigne un colocataire et le membre qui saisit ; chaque ligne désigne une commande et un produit.
- Contraintes : e-mail unique, rôle et statut limités par `CHECK`, prix et quantités supérieurs à 0. Colocataire ou produit utilisé : suppression bloquée (`RESTRICT`) ; lignes effacées avec leur commande (`CASCADE`).
- Pas de suppression logique au départ : elle viendra avec la corbeille (niveau 3). Schéma dessiné : `docs/schema.md`.

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [ ] | 07-12-2026 (prévu) | ETU 2 (prévu) |
| Pagination | [ ] | 07-12-2026 (prévu) | ETU 2 (prévu) |
| Détail | [ ] | 07-12-2026 (prévu) | ETU 2 (prévu) |
| Page 404 pour un identifiant inexistant | [ ] | 07-12-2026 (prévu) | ETU 2 (prévu) |
| Formulaire de création avec validation côté serveur | [ ] | 07-12-2026 (prévu) | ETU 2 (prévu) |
| Modification | [ ] | 07-12-2026 (prévu) | ETU 2 (prévu) |
| Suppression avec confirmation | [ ] | 07-12-2026 (prévu) | ETU 2 (prévu) |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | 07-12-2026 (prévu) | ETU 1 (prévu) |
| Connexion avec mot de passe haché | [ ] | 07-12-2026 (prévu) | ETU 1 (prévu) |
| Déconnexion | [ ] | 07-12-2026 (prévu) | ETU 1 (prévu) |
| Protection des pages selon le rôle | [ ] | 07-12-2026 (prévu) | ETU 1 (prévu) |
| Contrôle des droits sur chaque route | [ ] | 08-12-2026 (prévu) | Les deux (prévu) |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07-12-2026 | Environ 2 h | Étapes 1, 2, 3 et 5 ; droits par rôle (étape 4) ; début du code d'authentification (étape 7) | Pistes de recherche (étape 4) ; colocataires de la liste à la suppression (étape 6) ; pages d'inscription et de connexion, contrôle des rôles (étape 7) ; maquettes et messages (étape 8) ; README (étape 9) | Versions de PHP différentes entre les deux membres (résolu) |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** routes , acces à la base

**Points à reprendre avec l'enseignant :** …
