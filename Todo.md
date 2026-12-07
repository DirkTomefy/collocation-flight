# CollocationFlight : gestion d'une colocation en Flight PHP

- **Équipe** : Tomefy et Tsimbina, répartition par fonctionnalité.
- **Stack** : PHP 8, Flight v3, `SimplePdo`, SQLite (`storage/database.sqlite`), vues Twig 3, un fichier CSS. Pas de framework JS.
- **Durée** : 2 jours, 3 h par jour et par personne (180 min). Jour 1 = 07-12-2026, jour 2 = 08-12-2026.
- **Règle** : si le temps manque, faire seulement les P1.

## Le projet

Les membres d'une colocation enregistrent les colocataires et les commandes d'achats communs. Une commande est passée pour un colocataire et contient des lignes ; chaque ligne concerne un produit (riz, savon, électricité). Dans le code et en base, le colocataire est le « client » du PDF (`customers`). Le gestionnaire gère les produits et suit les dépenses. L'administrateur gère les comptes et les rôles. Les montants sont en ariary entiers.

## Niveaux de réalisation

| Niveau (PDF) | Contenu | Priorité | Tâches |
|---|---|---|---|
| 1, socle | Inscription, connexion, rôles, colocataires (liste, détail, formulaire, suppression) | P1 | J1-04, J1-05, J1-07, J1-15, J1-16, J1-17, J1-18, J2-15 |
| 2, complet | Produits et commandes, tri, recherche, filtres, tableau de bord, profil | P1 | J2-01 à J2-05, J2-10 à J2-14 |
| 3, avancé | Mot de passe oublié, historique, corbeille, journal des actions | P3 | J2-30, J2-31, J2-32, J2-33 |

## Rôles et droits

- **Visiteur** : personne non connectée.
- **Utilisateur** : membre de la colocation qui saisit les commandes.
- **Gestionnaire** : responsable de l'activité (produits, suppressions, tableau de bord).
- **Administrateur** : responsable des comptes et des rôles. Il a aussi les droits du gestionnaire.

En base, `role` vaut `user`, `gestionnaire` ou `admin`. Le visiteur n'a pas de compte : c'est l'absence de session.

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

## Correspondance avec le suivi d'avancement

Le fichier `Flightphp-Avancement-20260712.md` fait référence.

| Étape du suivi | Tâches |
|---|---|
| 4. Cahier des charges et pistes | J1-20, J2-23 |
| 5. Modèle de données et base | J1-10, J1-11, J1-12, J1-13 |
| 6. Colocataires : liste, pagination | J1-15 |
| 6. Colocataires : détail, 404 | J1-16 |
| 6. Colocataires : création, modification | J1-17 |
| 6. Colocataires : suppression | J1-18 |
| 7. Authentification et rôles | J1-04, J1-05, J1-07, J2-15 |
| 8. Maquettes et retours visuels | J2-19, J1-14, J1-15, J1-17 |
| 9. Jalon | J1-13, J1-15, J2-22 |

## Questions à trancher avant de commencer

| Sujet | Valeur retenue |
|---|---|
| Premier administrateur | Créé par `seed.sql` (`admin@coloc.mg`, mot de passe `coloc123`). |
| Modification des lignes d'une commande | Non prévue : on supprime et on recrée. Seul le statut change. |
| Catégories de produits | Fixées par `seed.sql`, pas d'écran. |
| Suppression d'un compte | Non prévue. |
| Suppression d'un colocataire ou d'une commande | Définitive. La corbeille (P3) ajoutera `deleted_at`. |

## Suivi du temps : règles

- **Théo.** = estimation en minutes. **Réel** = à remplir après la tâche. **✔** = tâche finie.
- Si une tâche atteint 1,5 × son temps théorique (et au moins 15 min), s'arrêter, noter le dépassement, redécouper.
- Priorités : **P1** obligatoire, **P2** important, **P3** bonus.

## Modèle de données

Voir `sql/schema.sql` et le schéma `docs/schema.md`.

| Table | Champs |
|---|---|
| `users` | `id`, `name`, `email` unique, `password_hash`, `role`, `failed_attempts`, `locked_until`, `created_at` |
| `customers` | `id`, `name`, `phone`, `address`, `created_at`, `updated_at` |
| `categories` | `id`, `name` unique |
| `products` | `id`, `category_id`, `name` unique, `price`, `available`, `created_at` |
| `orders` | `id`, `customer_id`, `user_id`, `status`, `created_at`, `updated_at` |
| `order_lines` | `id`, `order_id` (`ON DELETE CASCADE`), `product_id`, `quantity`, `unit_price` |

---

## Jour 1 : socle, authentification, rôles, colocataires

### Cahier des charges du jour

**Fonctionnalités**

- **Compte (Tomefy)** : s'inscrire, se connecter, se déconnecter.
- **Accès et navigation (Tomefy)** : pages protégées, menu selon le rôle, page d'accueil, pages 403, 404 et 500.
- **Colocataires (Tsimbina)** : liste paginée avec recherche et tri, fiche, création, modification, suppression.
- **Retour utilisateur (Tsimbina)** : messages de succès et d'erreur, liste vide, état d'envoi.

**Règles métier**

| Règle | Énoncé | Prio | Tâches |
|---|---|---|---|
| R1-01 | Le site démarre ; la base et les données de démonstration se recréent avec les deux scripts SQL. | P1 | J1-01, J1-10, J1-11, J1-12, J1-13 |
| R1-02 | Une adresse e-mail correspond à un seul compte. Le mot de passe fait au moins 8 caractères. Toute inscription crée un `user`. | P1 | J1-04 |
| R1-03 | Le message d'erreur de connexion ne dit pas si l'e-mail existe. La session expire après 30 minutes d'inactivité. | P1 | J1-05 |
| R1-04 | Après 5 échecs de connexion, le compte est bloqué 15 minutes. | P2 | J1-06 |
| R1-05 | Les droits suivent le tableau « Rôles et droits » et sont vérifiés par le serveur. | P1 | J1-07 |
| R1-06 | Tout POST exige un jeton CSRF valide. | P1 | J1-03F |
| R1-07 | La liste des colocataires est paginée, triée et filtrée par la base. | P1 | J1-15 |
| R1-08 | Un identifiant inconnu affiche la page 404. | P1 | J1-16 |
| R1-09 | Le nom du colocataire est obligatoire. La validation se fait sur le serveur. | P1 | J1-17 |
| R1-10 | Un colocataire qui a des commandes ne peut pas être supprimé. | P1 | J1-18 |

| Écran | Description | Prio | Tâches |
|---|---|---|---|
| E1-01 | Layout et messages flash | P1 | J1-02, J1-14 |
| E1-02 | Inscription et connexion | P1 | J1-04A, J1-05A |
| E1-03 | Accueil, menu, pages 403, 404, 500 | P1 | J1-07A, J1-08, J1-09 |
| E1-04 | Liste et fiche des colocataires | P1 | J1-15A, J1-16A |
| E1-05 | Formulaire et confirmation de suppression d'un colocataire | P1 | J1-17A, J1-18A |

### Réalisation

**À apprendre** : routes, middlewares, Twig, `SimplePdo`, sessions, pagination SQL.

| ID | Fonctionnalité | Type | Tâche | Dépend de | Dev | Prio | Théo. | Réel | ✔ | Fichiers |
|---|---|---|---|---|---|---|---|---|---|---|
| J1-01F | Installation | Fonction | composer, autoload PSR-4 `App\`, `index.php`, `routes.php` | — | Tomefy | P1 | 15 | | ✔ | + composer.json · + public/index.php · + app/config/routes.php |
| J1-02F | Layout | Fonction | Twig 3, `Flight::register('view', ...)`, helper `view()` | J1-01F | Tomefy | P1 | 10 | | ✔ | + app/config/twig.php · + app/helpers.php · ~ public/index.php |
| J1-02A | Layout | Affichage | `layout.twig` (blocs `title` et `content`) et `style.css` | J1-02F | Tomefy | P1 | 10 | | ✔ | + app/views/layout.twig · + public/style.css |
| J1-03F | CSRF | Fonction | `CsrfMiddleware` sur tous les POST, `csrf_field()` dans Twig | J1-02F | Tomefy | P1 | 15 | | ✔ | + app/middlewares/CsrfMiddleware.php · ~ app/helpers.php · ~ app/config/twig.php · ~ public/index.php |
| J1-10S | Base SQLite | SQL | Vérifier `php -m`, créer `storage/database.sqlite` | — | Tsimbina | P1 | 5 | | ✔ | + storage/database.sqlite |
| J1-11S | Schéma | SQL | `schema.sql` : 6 tables, `CHECK`, clés étrangères, index ; schéma dessiné | J1-10S | Tsimbina | P1 | 20 | | ✔ | + sql/schema.sql · + docs/schema.md |
| J1-12F | Configuration | Fonction | `config.php` (DSN), `Flight::register('db', SimplePdo)`, clés étrangères actives | J1-10S, ⚠ J1-01F | Tsimbina | P1 | 5 | | ✔ | + app/config/config.php · ~ public/index.php |
| J1-13S | Seed | SQL | `seed.sql` : comptes de démo, colocataires, produits, commandes | J1-11S | Tsimbina | P1 | 10 | | ✔ | + sql/seed.sql |
| J1-04S | Inscription | SQL | `UserModel` : `findByEmail`, `create` (rôle `user` fixé) | ⚠ J1-11S, ⚠ J1-12F | Tomefy | P1 | 5 | | ✔ | + app/models/UserModel.php |
| J1-04F | Inscription | Fonction | Validation serveur, `password_hash`, e-mail unique, routes | J1-03F, J1-04S | Tomefy | P1 | 10 | | ✔ | + app/controllers/AuthController.php · ~ app/config/routes.php |
| J1-04A | Inscription | Affichage | Formulaire d'inscription, erreurs par champ | J1-02A, J1-04F | Tomefy | P1 | 6 | |  | + app/views/auth/register.twig |
| J1-05F | Connexion | Fonction | Terminer : session expirée après 30 min, déconnexion en POST (connexion déjà codée) | J1-04F | Tomefy | P1 | 6 | |  | ~ app/controllers/AuthController.php · ~ public/index.php · ~ app/config/routes.php |
| J1-05A | Connexion | Affichage | Formulaire de connexion, bouton Déconnexion | J1-05F | Tomefy | P1 | 6 | |  | + app/views/auth/login.twig |
| J1-06S | Limite de tentatives | SQL | `UserModel` : compter les échecs, bloquer, remettre à 0 | J1-04S | Tomefy | P2 | 5 | | ✔ | ~ app/models/UserModel.php |
| J1-06F | Limite de tentatives | Fonction | 5 échecs bloquent 15 min | J1-06S, J1-04F | Tomefy | P2 | 10 | | ✔ | ~ app/controllers/AuthController.php |
| J1-07F | Autorisation | Fonction | `AuthMiddleware` et `RoleMiddleware` (rôle minimum) sur des groupes de routes, rôle relu en base | J1-05F | Tomefy | P1 | 15 | |  | + app/middlewares/AuthMiddleware.php · + app/middlewares/RoleMiddleware.php · ~ app/config/routes.php |
| J1-07A | Autorisation | Affichage | Page 403 | J1-07F | Tomefy | P1 | 5 | |  | + app/views/errors/403.twig |
| J1-08F | Navigation | Fonction | `HomeController`, variables Twig `current_user` et `current_path`, route `/` | J1-07F | Tomefy | P1 | 5 | |  | + app/controllers/HomeController.php · ~ app/config/twig.php · ~ app/config/routes.php |
| J1-08A | Navigation | Affichage | Menu selon le rôle, lien actif, page d'accueil | J1-08F, J1-02A | Tomefy | P1 | 8 | |  | + app/views/partials/menu.twig · + app/views/home/index.twig · ~ app/views/layout.twig · ~ public/style.css |
| J1-09F | Pages d'erreur | Fonction | `Flight::map('notFound')` et `Flight::map('error')`, détail dans le journal serveur | J1-02F | Tomefy | P1 | 5 | |  | ~ public/index.php |
| J1-09A | Pages d'erreur | Affichage | Pages 404 et 500 sans détail technique | J1-09F | Tomefy | P1 | 5 | |  | + app/views/errors/404.twig · + app/views/errors/500.twig |
| J1-14F | Messages flash | Fonction | Helper `flash()` et fonction Twig `flash_messages()` | ⚠ J1-02F | Tsimbina | P1 | 5 | |  | ~ app/helpers.php · ~ app/config/twig.php |
| J1-14A | Messages flash | Affichage | Partial des messages, inclus dans le layout | J1-14F, ⚠ J1-02A | Tsimbina | P1 | 5 | |  | + app/views/partials/flash.twig · ~ app/views/layout.twig |
| J1-15S | Liste des colocataires | SQL | `CustomerModel` : `search` (recherche, tri en liste blanche, `LIMIT/OFFSET`), `count` | J1-13S | Tsimbina | P1 | 12 | |  | + app/models/CustomerModel.php |
| J1-15F | Liste des colocataires | Fonction | `CustomerController::index`, paramètres GET, calcul des pages, route `/customers` | J1-15S, ⚠ J1-07F | Tsimbina | P1 | 6 | |  | + app/controllers/CustomerController.php · ~ app/config/routes.php |
| J1-15A | Liste des colocataires | Affichage | Tableau, recherche, tri, pagination réutilisable, liste vide | J1-15F, ⚠ J1-02A | Tsimbina | P1 | 10 | |  | + app/views/customers/index.twig · + app/views/partials/pagination.twig · ~ public/style.css |
| J1-16S | Détail colocataire | SQL | `CustomerModel::find` et ses commandes en une seule requête avec `JOIN` | J1-15S | Tsimbina | P1 | 5 | |  | ~ app/models/CustomerModel.php |
| J1-16F | Détail colocataire | Fonction | `show`, 404 si identifiant inconnu, route | J1-16S, J1-15F | Tsimbina | P1 | 5 | |  | ~ app/controllers/CustomerController.php · ~ app/config/routes.php |
| J1-16A | Détail colocataire | Affichage | Fiche du colocataire avec ses commandes | J1-16F | Tsimbina | P1 | 8 | |  | + app/views/customers/show.twig |
| J1-17S | Formulaire colocataire | SQL | `CustomerModel` : `create`, `update` | J1-15S | Tsimbina | P1 | 6 | |  | ~ app/models/CustomerModel.php |
| J1-17F | Formulaire colocataire | Fonction | Création et modification : validation serveur, redirection après succès | J1-17S, J1-15F, J1-14F, ⚠ J1-03F | Tsimbina | P1 | 12 | |  | ~ app/controllers/CustomerController.php · ~ app/config/routes.php |
| J1-17A | Formulaire colocataire | Affichage | Formulaire commun, erreurs par champ, saisie conservée, bouton « Envoi… » | J1-17F | Tsimbina | P1 | 10 | |  | + app/views/customers/form.twig |
| J1-18S | Suppression colocataire | SQL | `CustomerModel` : `hasOrders`, `delete` | J1-15S | Tsimbina | P1 | 4 | |  | ~ app/models/CustomerModel.php |
| J1-18F | Suppression colocataire | Fonction | POST après confirmation, réservé au `gestionnaire`, refus si le colocataire a des commandes | J1-18S, J1-16F | Tsimbina | P1 | 6 | |  | ~ app/controllers/CustomerController.php · ~ app/config/routes.php |
| J1-18A | Suppression colocataire | Affichage | Page de confirmation | J1-18F | Tsimbina | P1 | 4 | |  | + app/views/customers/delete.twig |
| J1-20 | Questions du jour | — | Répondre ensemble, commencer les pistes de recherche | J1-09A, J1-18A | Tous | P1 | 10 | |  | aucun |

**Temps théorique du jour par type** (minutes, tâches communes comprises, hors P3)

| Type | Tomefy | Tsimbina |
|---|---|---|
| SQL | 10 | 62 |
| Fonction | 91 | 39 |
| Affichage | 40 | 37 |
| — | 10 | 10 |

**Synchronisation**

| Qui attend | Quoi | Livré par | En attendant |
|---|---|---|---|
| Tsimbina (J1-12F) | Installation (J1-01F) | Tomefy | Convenir des signatures et avancer avec des données écrites à la main |
| Tomefy (J1-04S) | Schéma (J1-11S) | Tsimbina | Convenir des signatures et avancer avec des données écrites à la main |
| Tomefy (J1-04S) | Configuration (J1-12F) | Tsimbina | Convenir des signatures et avancer avec des données écrites à la main |
| Tsimbina (J1-14F) | Layout (J1-02F) | Tomefy | Convenir des signatures et avancer avec des données écrites à la main |
| Tsimbina (J1-14A, J1-15A) | Layout (J1-02A) | Tomefy | Convenir des signatures et avancer avec des données écrites à la main |
| Tsimbina (J1-15F) | Autorisation (J1-07F) | Tomefy | Convenir des signatures et avancer avec des données écrites à la main |
| Tsimbina (J1-17F) | CSRF (J1-03F) | Tomefy | Convenir des signatures et avancer avec des données écrites à la main |

**Fini quand** : on se connecte, on parcourt la liste des colocataires page par page, on crée, modifie et supprime un colocataire. Une action interdite renvoie 403.

**Questions**
1. Pourquoi masquer un lien dans le menu ne protège-t-il rien ?
2. Pourquoi trier et paginer dans la base et pas dans le navigateur ?
3. Pourquoi rediriger après un POST réussi ?

---

## Jour 2 : produits, commandes, tableau de bord, profil

### Cahier des charges du jour

**Fonctionnalités**

- **Commandes (Tomefy)** : liste filtrée, détail, création avec plusieurs lignes, statut, suppression.
- **Produits (Tsimbina)** : liste filtrée, création, modification, suppression.
- **Tableau de bord (Tsimbina)** : dépenses du mois, commandes en cours, graphique des dépenses par produit.
- **Profil (Tsimbina)** : modifier son nom et son mot de passe.
- **Comptes et rôles (Tsimbina)** : lister les comptes, changer un rôle.
- **Niveau 3, si le temps le permet** : mot de passe oublié, historique, corbeille, journal des actions.

**Règles métier**

| Règle | Énoncé | Prio | Tâches |
|---|---|---|---|
| R2-01 | La liste des commandes se filtre par statut, colocataire et date. | P1 | J2-01 |
| R2-02 | Le total d'une commande est la somme de quantité × prix unitaire. Le prix est celui du jour de la commande. | P1 | J2-02, J2-03 |
| R2-03 | Une commande a un colocataire, au moins une ligne et des quantités supérieures à 0. Le membre qui saisit vient de la session. | P1 | J2-03 |
| R2-04 | Les statuts sont « en cours », « livrée », « payée », « annulée ». Un `user` ne change que ses commandes. | P1 | J2-04 |
| R2-05 | Seuls le `gestionnaire` et l'`admin` suppriment une commande, après confirmation. Ses lignes sont effacées. | P1 | J2-05 |
| R2-06 | Le prix d'un produit est supérieur à 0 et son nom est unique. | P1 | J2-10, J2-11 |
| R2-07 | Un produit déjà commandé ne peut pas être supprimé. | P1 | J2-12 |
| R2-08 | Les dépenses comptent seulement les commandes payées. | P1 | J2-13 |
| R2-09 | Le changement de mot de passe exige l'ancien. Le rôle n'est pas modifiable depuis le profil. | P1 | J2-14 |
| R2-10 | Seul l'`admin` change les rôles, jamais le sien. | P1 | J2-15 |
| R2-11 | Niveau 3 : réinitialisation du mot de passe, journal, historique et corbeille. | P3 | J2-30, J2-31, J2-32, J2-33 |

| Écran | Description | Prio | Tâches |
|---|---|---|---|
| E2-01 | Liste, détail et formulaire des commandes | P1 | J2-01A, J2-02A, J2-03A, J2-04A, J2-05A |
| E2-02 | Écrans des produits | P1 | J2-10A, J2-11A, J2-12A |
| E2-03 | Tableau de bord | P1 | J2-13A |
| E2-04 | Profil et comptes | P1 | J2-14A, J2-15A |
| E2-05 | Maquettes des écrans principaux | P1 | J2-19 |

### Réalisation

**À apprendre** : `JOIN` et problème N+1, transactions, agrégats SQL, contraintes `RESTRICT` et `CASCADE`.

| ID | Fonctionnalité | Type | Tâche | Dépend de | Dev | Prio | Théo. | Réel | ✔ | Fichiers |
|---|---|---|---|---|---|---|---|---|---|---|
| J2-19 | Maquettes | — | Croquis des écrans principaux : liste, détail, commande, tableau de bord | — | Tomefy | P1 | 8 | |  | + docs/maquettes.png |
| J2-01S | Liste des commandes | SQL | `OrderModel::search` : filtres statut, colocataire et date, tri, pagination, total | ⚠ J1-13S | Tomefy | P1 | 10 | |  | + app/models/OrderModel.php |
| J2-01F | Liste des commandes | Fonction | `OrderController::index`, route `/orders` | J2-01S, J1-07F | Tomefy | P1 | 6 | |  | + app/controllers/OrderController.php · ~ app/config/routes.php |
| J2-01A | Liste des commandes | Affichage | Tableau, filtres, statut en texte, pagination réutilisée | J2-01F, ⚠ J1-15A | Tomefy | P1 | 10 | |  | + app/views/orders/index.twig · ~ public/style.css |
| J2-02S | Détail d'une commande | SQL | Commande, colocataire et lignes sans requête dans une boucle | J2-01S | Tomefy | P1 | 6 | |  | ~ app/models/OrderModel.php |
| J2-02F | Détail d'une commande | Fonction | `show`, 404 si identifiant inconnu, route | J2-02S, J2-01F | Tomefy | P1 | 5 | |  | ~ app/controllers/OrderController.php · ~ app/config/routes.php |
| J2-02A | Détail d'une commande | Affichage | Lignes, total, colocataire, statut | J2-02F | Tomefy | P1 | 8 | |  | + app/views/orders/show.twig |
| J2-03S | Création d'une commande | SQL | `OrderModel::create` : commande et lignes dans une transaction, prix lu en base | J2-01S | Tomefy | P1 | 10 | |  | ~ app/models/OrderModel.php |
| J2-03F | Création d'une commande | Fonction | Validation (colocataire, au moins une ligne, quantité > 0), membre qui saisit pris dans la session | J2-03S, J2-02F, ⚠ J1-14F | Tomefy | P1 | 15 | |  | ~ app/controllers/OrderController.php · ~ app/config/routes.php |
| J2-03A | Création d'une commande | Affichage | Formulaire avec plusieurs lignes de produits | J2-03F, ⚠ J2-10S | Tomefy | P1 | 15 | |  | + app/views/orders/form.twig |
| J2-04F | Statut d'une commande | Fonction | Changer le statut (liste blanche, droits selon le rôle) | J2-02F | Tomefy | P1 | 6 | |  | ~ app/controllers/OrderController.php · ~ app/config/routes.php |
| J2-04A | Statut d'une commande | Affichage | Boutons de statut sur le détail | J2-04F, J2-02A | Tomefy | P1 | 4 | |  | ~ app/views/orders/show.twig |
| J2-05F | Suppression d'une commande | Fonction | Suppression après confirmation, réservée au `gestionnaire` | J2-02F | Tomefy | P1 | 6 | |  | ~ app/controllers/OrderController.php · ~ app/config/routes.php |
| J2-05A | Suppression d'une commande | Affichage | Page de confirmation | J2-05F | Tomefy | P1 | 4 | |  | + app/views/orders/delete.twig |
| J2-10S | Liste des produits | SQL | `ProductModel` : `search` (recherche, filtre par catégorie, tri, pagination), catégories | J1-13S | Tsimbina | P1 | 10 | |  | + app/models/ProductModel.php |
| J2-10F | Liste des produits | Fonction | `ProductController::index`, route `/products` | J2-10S, ⚠ J1-07F | Tsimbina | P1 | 8 | |  | + app/controllers/ProductController.php · ~ app/config/routes.php |
| J2-10A | Liste des produits | Affichage | Tableau, filtres, pagination réutilisée | J2-10F, J1-15A | Tsimbina | P1 | 8 | |  | + app/views/products/index.twig |
| J2-11S | Formulaire produit | SQL | `ProductModel` : `find`, `create`, `update` | J2-10S | Tsimbina | P1 | 4 | |  | ~ app/models/ProductModel.php |
| J2-11F | Formulaire produit | Fonction | Validation (prix > 0, nom unique), réservé au `gestionnaire` | J2-11S, J2-10F | Tsimbina | P1 | 8 | |  | ~ app/controllers/ProductController.php · ~ app/config/routes.php |
| J2-11A | Formulaire produit | Affichage | Formulaire commun création et modification | J2-11F | Tsimbina | P1 | 8 | |  | + app/views/products/form.twig |
| J2-12S | Suppression produit | SQL | `ProductModel` : `isOrdered`, `delete` | J2-10S | Tsimbina | P1 | 3 | |  | ~ app/models/ProductModel.php |
| J2-12F | Suppression produit | Fonction | Après confirmation ; refus si le produit a été commandé | J2-12S, J2-10F | Tsimbina | P1 | 5 | |  | ~ app/controllers/ProductController.php · ~ app/config/routes.php |
| J2-12A | Suppression produit | Affichage | Page de confirmation | J2-12F | Tsimbina | P1 | 3 | |  | + app/views/products/delete.twig |
| J2-13S | Tableau de bord | SQL | Dépenses du mois, commandes en cours, dépenses par produit | J1-13S | Tsimbina | P1 | 8 | |  | + app/models/StatsModel.php |
| J2-13F | Tableau de bord | Fonction | `DashboardController::index`, route réservée au `gestionnaire` | J2-13S, ⚠ J1-07F | Tsimbina | P1 | 5 | |  | + app/controllers/DashboardController.php · ~ app/config/routes.php |
| J2-13A | Tableau de bord | Affichage | Indicateurs et graphique en barres CSS | J2-13F, ⚠ J1-02A | Tsimbina | P1 | 8 | |  | + app/views/dashboard/index.twig · ~ public/style.css |
| J2-14S | Profil | SQL | `UserModel` : `updateProfile`, `updatePassword` | ⚠ J1-04S | Tsimbina | P1 | 4 | |  | ~ app/models/UserModel.php |
| J2-14F | Profil | Fonction | `ProfileController` : ancien mot de passe exigé, rôle non modifiable | J2-14S, ⚠ J1-07F | Tsimbina | P1 | 8 | |  | + app/controllers/ProfileController.php · ~ app/config/routes.php |
| J2-14A | Profil | Affichage | Formulaires du profil et du mot de passe | J2-14F | Tsimbina | P1 | 7 | |  | + app/views/profile/index.twig |
| J2-15S | Comptes et rôles | SQL | `UserModel` : `findAll` (sans `password_hash`), `updateRole` | J2-14S | Tsimbina | P1 | 4 | |  | ~ app/models/UserModel.php |
| J2-15F | Comptes et rôles | Fonction | `UserController`, réservé à l'`admin`, refus de changer son propre rôle | J2-15S, ⚠ J1-07F | Tsimbina | P1 | 6 | |  | + app/controllers/UserController.php · ~ app/config/routes.php |
| J2-15A | Comptes et rôles | Affichage | Tableau des comptes, liste déroulante du rôle | J2-15F | Tsimbina | P1 | 5 | |  | + app/views/admin/users.twig |
| J2-30F | Mot de passe oublié | Fonction | Lien valable 1 h écrit dans `storage/mails.log`, table `tokens` | J1-04S | Tomefy | P3 | 25 | |  | + app/controllers/PasswordController.php · ~ sql/schema.sql · ~ app/config/routes.php |
| J2-30A | Mot de passe oublié | Affichage | Formulaires « oublié » et « nouveau mot de passe » | J2-30F | Tomefy | P3 | 8 | |  | + app/views/auth/forgot.twig · + app/views/auth/reset.twig |
| J2-31F | Journal des actions | Fonction | Table `audit_log` : créations, modifications, suppressions, changements de rôle ; écran `admin` | J2-15F | Tsimbina | P3 | 20 | |  | + app/models/AuditModel.php · + app/views/admin/audit.twig · ~ sql/schema.sql |
| J2-32F | Historique | Fonction | Historique des changements de statut sur le détail d'une commande | J2-04F, J2-02A, ⚠ J2-31F | Tomefy | P3 | 15 | |  | ~ app/controllers/OrderController.php · ~ app/views/orders/show.twig |
| J2-33F | Corbeille | Fonction | `deleted_at`, restauration et suppression définitive des colocataires et commandes | J2-05F, ⚠ J1-18F | Tomefy | P3 | 25 | |  | + app/controllers/TrashController.php · + app/views/gestionnaire/trash.twig · ~ sql/schema.sql |
| J2-21 | Test croisé | — | Attaquer les écrans de l'autre avec les 4 rôles | J2-05A, J2-04A, J2-15A | Tous | P1 | 20 | |  | aucun |
| J2-22 | README et démo | — | `README.md` et répétition de la démo | J2-21 | Tous | P1 | 10 | |  | + README.md |
| J2-23 | Questions du jour | — | Répondre ensemble, finir les pistes de recherche | J2-22 | Tous | P1 | 10 | |  | aucun |

**Temps théorique du jour par type** (minutes, tâches communes comprises, hors P3)

| Type | Tomefy | Tsimbina |
|---|---|---|
| SQL | 26 | 33 |
| Fonction | 38 | 40 |
| Affichage | 41 | 39 |
| — | 48 | 40 |

**Synchronisation**

| Qui attend | Quoi | Livré par | En attendant |
|---|---|---|---|
| Tomefy (J2-01S) | Seed (J1-13S) | Tsimbina | Déjà livré le jour 1 |
| Tomefy (J2-01A) | Liste des colocataires (J1-15A) | Tsimbina | Déjà livré le jour 1 |
| Tomefy (J2-03F) | Messages flash (J1-14F) | Tsimbina | Déjà livré le jour 1 |
| Tomefy (J2-03A) | Liste des produits (J2-10S) | Tsimbina | Convenir des signatures et avancer avec des données écrites à la main |
| Tsimbina (J2-10F, J2-13F, J2-14F, J2-15F) | Autorisation (J1-07F) | Tomefy | Déjà livré le jour 1 |
| Tsimbina (J2-13A) | Layout (J1-02A) | Tomefy | Déjà livré le jour 1 |
| Tsimbina (J2-14S) | Inscription (J1-04S) | Tomefy | Déjà livré le jour 1 |
| Tomefy (J2-32F) | Journal des actions (J2-31F) | Tsimbina | Convenir des signatures et avancer avec des données écrites à la main |
| Tomefy (J2-33F) | Suppression colocataire (J1-18F) | Tsimbina | Déjà livré le jour 1 |

**Fini quand** : la démo du PDF passe : s'inscrire, créer un colocataire et une commande, filtrer une liste, tenter une action interdite, supprimer avec confirmation, consulter le tableau de bord.

**Questions**
1. En quoi consiste le problème N+1 ?
2. Pourquoi copier le prix dans la ligne de commande ?
3. Pourquoi créer la commande et ses lignes dans une transaction ?

---

## Fichiers touchés par plusieurs développeurs

| Fichier | Qui y touche | Tâches |
|---|---|---|
| `app/config/routes.php` | Tomefy, Tsimbina | J1-01F, J1-04F, J1-05F, J1-07F, J1-08F, J1-15F, J1-16F, J1-17F, J1-18F, J2-01F, J2-02F, J2-03F, J2-04F, J2-05F, J2-10F, J2-11F, J2-12F, J2-13F, J2-14F, J2-15F, J2-30F |
| `app/config/twig.php` | Tomefy, Tsimbina | J1-02F, J1-03F, J1-08F, J1-14F |
| `app/helpers.php` | Tomefy, Tsimbina | J1-02F, J1-03F, J1-14F |
| `app/models/UserModel.php` | Tomefy, Tsimbina | J1-04S, J1-06S, J2-14S, J2-15S |
| `app/views/layout.twig` | Tomefy, Tsimbina | J1-02A, J1-08A, J1-14A |
| `public/index.php` | Tomefy, Tsimbina | J1-01F, J1-02F, J1-03F, J1-12F, J1-05F, J1-09F |
| `public/style.css` | Tomefy, Tsimbina | J1-02A, J1-08A, J1-15A, J2-01A, J2-13A |
| `sql/schema.sql` | Tomefy, Tsimbina | J1-11S, J2-30F, J2-31F, J2-33F |


## CRUD par entité

| Entité | Création | Lecture | Modification | Suppression |
|---|---|---|---|---|
| Compte | J1-04 | J2-14, J2-15 | J2-14, J2-15 | non prévu : pas de suppression de compte |
| Colocataire | J1-17 | J1-15, J1-16 | J1-17 | J1-18 |
| Produit | J2-11 | J2-10 | J2-11 | J2-12 |
| Commande | J2-03 | J2-01, J2-02 | J2-04 | J2-05 |
| Ligne de commande | J2-03 | J2-02 | non prévu : supprimer la commande puis la recréer | J2-05 |
| Catégorie | J1-13 | J2-10 | non prévu : fixées par le seed | non prévu : fixées par le seed |

## Bonus P3

- Niveau 3 du PDF : J2-30 à J2-33.
- Facture imprimable d'une commande.
- Recherche en direct en JavaScript.

## Récapitulatif du temps

| Jour | Tomefy théo. | Tomefy réel | Écart | Tsimbina théo. | Tsimbina réel | Écart |
|---|---|---|---|---|---|---|
| J1 | 151 | | | 148 | | |
| J2 | 153 | | | 152 | | |
| **Total** | 304 | | | 300 | | |

## Journal des dépassements

| ID | Dev | Temps passé | Ce qui bloquait | Ce qui a débloqué |
|---|---|---|---|---|
| | | | | |

## Pièges fréquents

| Symptôme | Cause probable |
|---|---|
| `could not find driver` | Extension `pdo_sqlite` absente |
| `SQLSTATE[HY000]: General error: 1 no such table` | `schema.sql` non importé dans `storage/database.sqlite` |
| `FOREIGN KEY constraint failed` | Ligne parente absente, ou suppression bloquée par `RESTRICT` |
| `Class "App\controllers\..." not found` | Casse différente du dossier, ou `composer dump-autoload` oublié |
| `Variable "..." does not exist` | Variable non passée à `view()` (`strict_variables`) |
| `Unable to find template "..."` | Vue absente ou extension `.twig` oubliée |
| 404 sur toutes les routes | Serveur lancé sans `-t public` |

## Couverture des besoins

| Besoin | Tâches | Pièges à vérifier au test croisé |
|---|---|---|
| 1. Authentification | J1-04, J1-05, J1-06, J2-30 | mot de passe haché, expiration, erreur générique |
| 2. Autorisation | J1-07, J2-15 | contrôle serveur, les 4 rôles testés |
| 3. Navigation | J1-08, J1-09 | une adresse par écran, page introuvable |
| 4. Liste | J1-15, J2-01, J2-10 | pagination SQL, tri global, liste vide |
| 5. Détail | J1-16, J2-02 | identifiant inexistant, pas de N+1 |
| 6. Formulaire | J1-17, J2-03, J2-11 | validation serveur, pas de double envoi |
| 7. Suppression | J1-18, J2-05, J2-12 | confirmation, données liées |
| 8. Tableau de bord | J2-13 | indicateurs et graphique cohérents |
| 9. Profil | J2-14 | ancien mot de passe exigé |
| 10. Retour utilisateur | J1-09, J1-14 | pas de détail technique |
