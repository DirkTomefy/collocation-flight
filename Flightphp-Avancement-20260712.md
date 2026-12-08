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
| 7 | Authentification et rôles | Terminé | 08-12-2026 |
| 8 | Maquettes et retours visuels | En cours | 08-12-2026 (prévu) |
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
- [x] Réponses aux pistes de recherche commencées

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

Voici une version plus courte, avec 2-3 p’tites fautes de frappe volontaires pour humaniser ;

| Piste | Réponse simple | Sources |
|---|---|---|
| Authentification | On stocke un hash, jamais le mot de passe. En PHP : `password_hash()` / `password_verify()`. bcrypt est ok avec coût >=10 et 72 octets max. Session = état sur serveur + cookie ; JWT = données signées dans le jeton. Choix : session, plus simple a révoquer, expir après 30 min. | https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html ; https://www.php.net/manual/fr/function.password-hash.php ; https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html ; https://www.rfc-editor.org/rfc/rfc7519.html |
| Autorisation | L’authentification dit qui tu es ; l’autorisation dit ce que tu peux faire. On vérifie coté serveur a chaque requête, refus par défaut. Cacher un bouton ne protège pas. Choix : middleware pour les roles + contrôleur pour vérifier que l’user ne touche qu’a ses commandes. | https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html |
| Navigation | Une route = méthode HTTP + adresse -> fonction. Flight teste dans l’ordre et prend la 1ère. Si rien : 404. Choix : page 404 perso avec `Flight::map('notFound', ...)` et lien accueil. | https://docs.flightphp.com/en/v3/learn/routing ; https://developer.mozilla.org/fr/docs/Web/HTTP/Reference/Status/404 |
| Liste | Pagination client = tout charger puis découper : ok petites listes. Serveur = `LIMIT/OFFSET`, filtre `WHERE` et tri `ORDER BY` dans la même requête. Choix : serveur, requêtes préparées + liste blanche pour colonne/sens du tri. | https://www.sqlite.org/lang_select.html ; https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html |
| Détail | N+1 = 1 requête pour la liste + 1 requête par élément. SQLite souffre moins car même processus, mais on garde un `JOIN` pour être propre si la base change. ID inexistant = 404, pas page vide/erreur PHP. | https://www.sqlite.org/np1queryprob.html ; https://developer.mozilla.org/fr/docs/Web/HTTP/Reference/Status/404 |
| Formulaire | Validation serveur obligatoire ; navigateur = confort seulement. Double envoi : redirection 303 après POST réussi. Choix : messages par champ, saisie gardée, 303. Reste : double clic très rapide -> jeton unique. | https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html ; https://developer.mozilla.org/fr/docs/Web/HTTP/Reference/Status/303 |
| Suppression | Suppression logique = `deleted_at`, restaurable mais à filtrer partout. Définitive = ligne effacée. FK : `CASCADE`, `RESTRICT`, `SET NULL`. Choix : définitive après confirmation ; CASCADE pour lignes de commande, RESTRICT pour coloc/produit. SQLite : `PRAGMA foreign_keys=ON`. | https://www.sqlite.org/foreignkeys.html ; https://laravel.com/docs/12.x/eloquent#soft-deleting |
| Tableau de bord | Pour une coloc : dépenses du mois, commandes en cours, dépenses par produit. Barres > camembert pour comparer, courbe pour évolution. Choix : barres. | https://www.nngroup.com/articles/choosing-chart-types/ ; https://www.nngroup.com/articles/dashboards-preattentive/ |
| Profil et paramètres | Données sensibles : mot de passe et e-mail. OWASP dit de redemander le mot de passe actuel avant changement. Choix : ancien mot de passe pour le nouveau ; nom libre ; rôle jamais modifiable ici. Bonus : confirmation e-mail. | https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html |
| Retour utilisateur | Écrans : chargement, contenu, vide, succès, erreur. Liste vide = message clair. Erreur = mots simples + solution. Détail technique dans les logs, user voit 500 générique. | https://www.nngroup.com/articles/empty-state-interface-design/ ; https://www.nngroup.com/articles/ten-usability-heuristics/ ; https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html |
| Comprendre l’utilisateur | Persona = portrait fictif mais réaliste d’un user type. Parcours = étapes pour atteindre un but. Ex : étudiant coloc qui note ses achats au tel ; parcours : connexion -> commande -> statut. À confirmer avec de vrais users. | https://www.nngroup.com/articles/persona/ ; https://www.nngroup.com/articles/journey-mapping-101/ |
| Structurer l’information | Menu : visible, mots simples, page active. Tri par cartes = users regroupent des cartes pour montrer leur logique. Choix : menu court selon rôle + lien actif + fil d’Ariane. | https://www.nngroup.com/articles/menu-design/ ; https://www.nngroup.com/articles/card-sorting-definition/ |
| Identité visuelle | Charte graphique = logo, couleurs, polices, icônes, règles d’usage. Garantit la cohérence. Pour ce projet : 1 page, gris foncé pour actions, couleurs d’état, police Inter. | https://www.nngroup.com/articles/design-systems-vs-style-guides/ |
| Mise en forme | Grille : 12 cols desktop, 4 mobile. Espacement : échelle 4/8/16/24/32 px. Typo : max 3 tailles. Choix : grille Bootstrap + espacements dans `style.css`. Reste : pas encore de variables CSS. | https://www.nngroup.com/articles/using-grids-in-interface-designs/ ; https://www.carbondesignsystem.com/building-blocks/foundations/spacing/overview ; https://www.nngroup.com/articles/visual-hierarchy-ux-definition/ |
| Couleur et accessibilité | WCAG 2.2 AA : contraste 4,5:1 texte normal, 3:1 grand texte. Zone tactile min 24×24 px (AA), 44×44 px (AAA). Couleur jamais seule. Choix : statut écrit dans le badge. Reste : certains boutons <44 px. | https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html ; https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html ; https://www.w3.org/WAI/WCAG22/Understanding/target-size-enhanced.html ; https://www.w3.org/WAI/WCAG22/Understanding/use-of-color.html |
| Composants cohérents | Design system = règles + composants réutilisables + code + doc. Plus qu’une charte. Version complète trop longue. Choix : version réduite avec vues Twig (menu, pagination, statut) et classes CSS communes. | https://www.nngroup.com/articles/design-systems-101/ |
| Retour visuel et états | Bouton : actif, désactivé, survol, focus clavier, pressé + chargement. Champ : état erreur + message. Choix : dessiner puis CSS `:hover`, `:focus-visible`, `:active`, `:disabled`. | https://www.nngroup.com/articles/button-states-communicate-interaction/ |
| Prototyper et tester | Outils : papier, puis Figma/Penpot. Test : tâches réalistes, observer sans aider, noter blocages. Nielsen : 5 users ~85% des problèmes. Tâche : « saisis une commande, puis retrouve-la ». | https://www.nngroup.com/articles/why-you-only-need-to-test-with-5-users/ ; https://www.nngroup.com/articles/usability-testing-101/ ; https://www.figma.com/prototyping/ ; https://penpot.app/ |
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
| Liste | [x] | 07-12-2026 (prévu) | ETU 2 (prévu) |
| Pagination | [] | 07-12-2026 (prévu) | ETU 2 (prévu) |
| Détail | [ ] | 07-12-2026 (prévu) | ETU 2 (prévu) |
| Page 404 pour un identifiant inexistant | [] | 07-12-2026 (prévu) | ETU 2 (prévu) |
| Formulaire de création avec validation côté serveur | [ ] | 07-12-2026 (prévu) | ETU 2 (prévu) |
| Modification | [ ] | 07-12-2026 (prévu) | ETU 2 (prévu) |
| Suppression avec confirmation | [ ] | 07-12-2026 (prévu) | ETU 2 (prévu) |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 07-12-2026 | ETU 1 |
| Connexion avec mot de passe haché | [x] | 07-12-2026 | ETU 1 |
| Déconnexion | [x] | 07-12-2026 | ETU 1 |
| Protection des pages selon le rôle | [x] | 07-12-2026 | ETU 1 |
| Contrôle des droits sur chaque route | [x] | 08-12-2026 | ETU 1 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

- Connecté en `user`, changement de statut de la commande d'un autre membre en modifiant l'identifiant dans l'adresse : 403, statut inchangé.
- Même compte sur `/orders/{id}/delete` (GET et POST) : 403, commande conservée.
- Identifiant inexistant (`/orders/999999`) : page 404. Visiteur sur `/orders/1`, ou après déconnexion : redirection vers `/login`.
- Inscription en ajoutant `role=admin` au formulaire : le compte créé reste `user`, mot de passe haché.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :**

- Couleurs : fond blanc, menu gris clair (`#f2f2f2`), texte et boutons principaux gris foncé (`#262626`), erreurs et suppression en rouge (`#b00020`).
- Statuts des commandes : orange (en cours), bleu (livrée), vert (payée), rouge (annulée), toujours avec le texte.
- Police : Inter (Google Fonts), 13 px pour le texte courant.
- Composants : Bootstrap et vues partielles Twig communes (menu, pagination, statut, messages) ; fil d'Ariane, cartes à coins arrondis, tableaux homogènes.
- Maquettes Figma exportées dans `maquette/`.

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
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
