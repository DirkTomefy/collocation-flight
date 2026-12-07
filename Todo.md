# ColocDépenses : partage des dépenses de colocation en Flight PHP

- **Équipe** : Tomefy et Tsimbina, répartition par fonctionnalité.
- **Stack** : PHP 8, Flight v3 (`flightphp/core`), `SimplePdo`, SQLite (fichier `storage/database.sqlite`, aucun serveur), vues Twig 3 (`twig/twig`), un fichier CSS. Pas de framework JS.
- **Durée** : 2 jours, 3 h par jour et par personne (180 min).
- **Règle** : si le temps manque, faire seulement les P1.
- **Base de départ** : squelette MVC écrit à la main (pas de code de référence).
- **E-mails** : simulés, les liens sont écrits dans `storage/mails.log`.
- **Documentation de syntaxe** : [docs/01-flight.md](docs/01-flight.md), [docs/02-base-de-donnees.md](docs/02-base-de-donnees.md), [docs/03-php-securite-formulaires.md](docs/03-php-securite-formulaires.md), [documentation Twig 3](https://twig.symfony.com/doc/3.x/templates.html).

## Le projet

Dans une colocation, chacun enregistre ce qu'il paie (courses, loyer, factures) et peut commenter les dépenses des autres. L'application calcule le total du mois, la part de chacun et le solde (payé moins part). Tous les membres voient toutes les dépenses. Un gestionnaire valide ou conteste les dépenses et gère la corbeille. Un administrateur gère en plus les comptes et les rôles. Une seule colocation par installation.

Calcul : part = total des dépenses non contestées et non supprimées de la période / nombre de membres.

## Rôles et droits

- **Visiteur** : personne non connectée.
- **Utilisateur** : colocataire qui saisit ses dépenses.
- **Gestionnaire** : colocataire qui contrôle les dépenses et gère la corbeille.
- **Administrateur** : colocataire responsable des comptes et des rôles. Il a aussi les droits du gestionnaire.

En base, `role` vaut `user`, `gestionnaire` ou `admin`. Le visiteur n'a pas de compte : c'est l'absence de session. Dans ce document, « membre » désigne toute personne connectée, quel que soit son rôle.

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Voir la page d'accueil | Oui | Oui | Oui | Oui |
| S'inscrire, se connecter, réinitialiser un mot de passe oublié | Oui | Non | Non | Non |
| Se déconnecter, modifier son profil et son mot de passe | Non | Oui | Oui | Oui |
| Consulter les dépenses (liste, détail) et le tableau de bord | Non | Oui | Oui | Oui |
| Ajouter une dépense | Non | Oui | Oui | Oui |
| Commenter une dépense | Non | Oui | Oui | Oui |
| Modifier une dépense | Non | Les siennes | Toutes | Toutes |
| Supprimer une dépense (mise à la corbeille) | Non | Les siennes | Toutes | Toutes |
| Valider ou contester une dépense | Non | Non | Oui | Oui |
| Consulter la corbeille, restaurer, supprimer définitivement | Non | Non | Oui | Oui |
| Consulter la liste et la fiche des colocataires | Non | Non | Non | Oui |
| Créer, modifier, supprimer un colocataire | Non | Non | Non | Oui |
| Changer le rôle d'un autre compte | Non | Non | Non | Oui |

## Correspondance avec le suivi d'avancement

Le fichier `Flightphp-Avancement-20260712.md` fait référence : cette todo-list suit ses étapes. Dans notre contexte, l'entité « clients » des étapes 6 et 9 est le **colocataire** (table `users`) : un colocataire a des dépenses comme un client a des commandes. Jour 1 = 07-12-2026, jour 2 = 08-12-2026.

| Étape du suivi | Tâches |
|---|---|
| 3. Premier « Hello » | J1-01 |
| 4. Cahier des charges et pistes de recherche | J1-20, J2-16 |
| 5. Modèle de données et base SQLite | J1-10, J1-11, J1-12, J1-13 |
| 6. Liste | J2-17 |
| 6. Pagination | J2-17 |
| 6. Détail, page 404 pour un identifiant inexistant | J2-17 |
| 6. Formulaire de création avec validation côté serveur | J2-20 |
| 6. Modification | J2-20 |
| 6. Suppression avec confirmation | J2-21 |
| 7. Inscription, connexion, déconnexion | J1-04, J1-05 |
| 7. Protection des pages selon le rôle | J1-07 |
| 7. Contrôle des droits sur chaque route | J1-07, J2-01, J2-05, J2-17, J2-18, J2-20, J2-21 |
| 8. Maquettes | J2-19 |
| 8. Messages, liste vide, retour après une action | J1-14, J1-16, J1-19 |
| 9. Jalon de fin de séance | J1-13, J2-17, J2-15 |

## Structure des dossiers

```
public/index.php          point d'entrée
public/style.css
app/config/config.php     configuration commitée (DSN SQLite, sans secret)
app/config/routes.php
app/config/twig.php       environnement Twig : dossier des vues, fonctions et variables globales
app/controllers/
app/models/
app/middlewares/
app/views/                fichiers .twig : layout.twig, partials/, home/, auth/, expenses/, dashboard/, profile/, gestionnaire/, admin/, errors/
sql/schema.sql
sql/seed.sql
storage/mails.log
storage/database.sqlite   base locale (non commitée, chacun recrée la sienne)
```

## Questions à trancher avant de commencer

Valeur retenue par défaut. À modifier avant de coder si vous n'êtes pas d'accord.

| Sujet | Valeur retenue |
|---|---|
| Arrondi de la part | Calcul en centimes : `intdiv(total, nombre de membres)`. Le reste (moins d'un centime par membre) n'est pas réparti. |
| Compte dont l'e-mail n'est pas vérifié | Il peut se connecter et saisir des dépenses. L'adresse est affichée « non vérifiée » dans le profil. |
| Dépense supprimée encore visible ? | Non : absente de la liste, du détail (404) et des totaux. Visible seulement dans la corbeille (`gestionnaire` et `admin`). |
| Dépense contestée | Visible dans la liste avec un badge. Exclue des totaux. |
| Modification d'une dépense | Possible pour le payeur, le `gestionnaire` et l'`admin`. La dépense modifiée repasse « à vérifier ». |
| Membre qui s'inscrit en cours de mois | Le nombre de membres est celui du jour où l'on affiche. La part de tout le mois est recalculée. |
| Premier administrateur | Créé par `seed.sql`. Il attribue ensuite les rôles depuis l'écran des comptes. |
| Droits cumulés | `admin` a tous les droits de `gestionnaire`, qui a tous ceux de `user`. |
| Changement de son propre rôle | Interdit, même pour l'`admin` : il reste ainsi toujours au moins un administrateur. |
| Qui compte dans le partage ? | Tous les comptes, quel que soit leur rôle : le gestionnaire et l'administrateur sont aussi colocataires. |
| Suppression d'un colocataire | Réservée à l'`admin`, avec confirmation. Définitive, mais refusée s'il a des dépenses, des commentaires ou un historique, et sur son propre compte. |

## Suivi du temps : règles

- **Théo.** = temps estimé en minutes, déjà rempli. **Réel** = à remplir juste après la tâche. **✔** = `✔` quand la tâche est finie.
- Lancer un minuteur à chaque tâche.
- **Règle du 1,5 ×** : si une tâche atteint 1,5 × son temps théorique (et au moins 15 min), on s'arrête, on écrit dans le journal des dépassements, on redécoupe (`J1-07F2`). Un dépassement n'est pas une faute, c'est une information pour mieux estimer.
- Le soir : reporter les totaux dans le récapitulatif, puis commit.
- Priorités : **P1** obligatoire, **P2** important, **P3** bonus.

## Modèle de données

SQLite n'a pas de `ENUM`, de `DATETIME` ni de `DECIMAL` : énumérations en `TEXT` avec `CHECK`, dates en `TEXT` (`YYYY-MM-DD` ou `YYYY-MM-DD HH:MM:SS`), montants en centimes (`INTEGER`). Voir `docs/02-base-de-donnees.md`.

| Table | Champs |
|---|---|
| `users` | `id` INTEGER PK AUTOINCREMENT, `name` TEXT, `email` TEXT UNIQUE, `password_hash` TEXT, `role` TEXT CHECK ('user','gestionnaire','admin') défaut 'user', `email_verified_at` TEXT NULL, `per_page` INTEGER défaut 10, `failed_attempts` INTEGER défaut 0, `locked_until` TEXT NULL, `created_at` TEXT défaut CURRENT_TIMESTAMP |
| `expenses` | `id`, `user_id` FK users (payeur), `title` TEXT, `amount_cents` INTEGER, `category` TEXT CHECK ('courses','loyer','factures','autre') défaut 'courses', `status` TEXT CHECK ('a_verifier','validee','contestee') défaut 'a_verifier', `spent_on` TEXT (date), `note` TEXT NULL, `created_at`, `updated_at` TEXT NULL, `deleted_at` TEXT NULL |
| `comments` | `id`, `expense_id` FK expenses ON DELETE CASCADE, `user_id` FK users, `body` TEXT, `created_at` |
| `expense_history` | `id`, `expense_id` FK expenses ON DELETE CASCADE, `user_id` FK users, `action` TEXT, `details` TEXT, `created_at` |
| `tokens` (P3, créée par J2-02S) | `id`, `user_id` FK users ON DELETE CASCADE, `type` TEXT CHECK ('reset','verify'), `token_hash` TEXT, `new_email` TEXT NULL, `expires_at` TEXT, `used_at` TEXT NULL |
| `journal` | `id`, `user_id` INTEGER, `action` TEXT, `target` TEXT, `created_at` (aucune clé étrangère vers `expenses` : la trace survit à la suppression) |


---

## Jour 1 : socle, authentification, autorisation, navigation, liste, formulaire

### Cahier des charges du jour

**Fonctionnalités**

- **Compte (Tomefy)** : s'inscrire, se connecter, se déconnecter.
- **Accès et navigation (Tomefy)** : pages protégées, menu selon les 4 rôles, fil d'Ariane, page d'accueil, pages 403, 404 et 500.
- **Liste des dépenses (Tsimbina)** : consulter, rechercher, filtrer par catégorie, mois et payeur, trier, paginer, voir le total.
- **Ajout d'une dépense (Tsimbina)** : libellé, montant, catégorie, date, note facultative.
- **Retour utilisateur (Tsimbina)** : messages de succès et d'erreur, message de liste vide, état d'envoi.

**Règles métier**

| Règle | Énoncé | Prio | Tâches |
|---|---|---|---|
| R1-01 | Le site démarre et la page `/` répond. Chacun recrée sa base et les données de démo avec `schema.sql` et `seed.sql`. | P1 | J1-01, J1-10, J1-11, J1-12, J1-13 |
| R1-02 | Une adresse e-mail correspond à un seul compte. Le mot de passe fait au moins 8 caractères. | P1 | J1-04 |
| R1-03 | Toute inscription crée un utilisateur (`user`). Personne ne choisit son rôle. | P1 | J1-04S, J1-04F |
| R1-04 | Le message d'erreur de connexion ne dit pas si l'e-mail existe. | P1 | J1-05F |
| R1-05 | Après 5 échecs de connexion, le compte est bloqué 15 minutes. | P2 | J1-06 |
| R1-06 | La session expire après 30 minutes d'inactivité. | P1 | J1-05F |
| R1-07 | Sans connexion, aucune dépense n'est visible. La corbeille est réservée au `gestionnaire` et à l'`admin`, les comptes à l'`admin` seul. | P1 | J1-07 |
| R1-08 | Tout POST exige un jeton CSRF valide. | P1 | J1-03F |
| R1-09 | Tout membre voit toutes les dépenses de la colocation. | P1 | J1-15S, J1-16F |
| R1-10 | Le payeur d'une dépense est la personne connectée qui la saisit. | P1 | J1-19F |
| R1-11 | Le montant est supérieur à 0. La date n'est pas dans le futur. | P1 | J1-19F, J1-19A |
| R1-12 | Une nouvelle dépense a le statut « à vérifier » et la catégorie « courses » par défaut. | P1 | J1-11S, J1-18A, J1-19S |
| R1-13 | Les totaux excluent les dépenses contestées et supprimées. | P1 | J1-15S, J1-16F |

| Écran | Description | Prio | Tâches |
|---|---|---|---|
| E1-01 | Layout commun, messages flash | P1 | J1-02, J1-14 |
| E1-02 | Inscription et connexion | P1 | J1-04A, J1-05A |
| E1-03 | Accueil, menu, fil d'Ariane | P1 | J1-08 |
| E1-04 | Pages 403, 404 et 500 | P1 | J1-07A, J1-09 |
| E1-05 | Liste avec filtres, tri et pagination | P1 | J1-16A, J1-17 |
| E1-06 | Formulaire d'ajout d'une dépense | P1 | J1-18, J1-19A |

### Réalisation

**À apprendre** : routes, groupes, middlewares, Twig (`extends`, `block`, `include`, `{{ }}` et échappement automatique), `Flight::register`, `Flight::request()`, `SimplePdo`, sessions PHP. Lire les 3 fichiers de `docs/` et la documentation Twig au fil des tâches. Les vues se font en Twig : ignorer les exemples de vues PHP (`<?= ?>`, `htmlspecialchars`) de `docs/`.

**Légende « Dépend de »** : `—` aucune dépendance, `J1-03F` sa propre tâche, `⚠ J1-11S` tâche d'un coéquipier. Lettre de l'ID : `S` = SQL, `F` = Fonction, `A` = Affichage (sans lettre : pas de type). Fichiers : `+` à créer, `~` à modifier. Ordre de travail : SQL, puis Fonction, puis Affichage.

| ID | Fonctionnalité | Type | Tâche | Dépend de | Dev | Prio | Théo. | Réel | ✔ | Fichiers |
|---|---|---|---|---|---|---|---|---|---|---|
| J1-01F | Installation | Fonction | composer, autoload PSR-4 `App\`, `index.php`, `routes.php`, git, page `/` répond | — | Tomefy | P1 | 15 | | ✔ | + composer.json · + public/index.php · + app/config/routes.php · + .gitignore |
| J1-02F | Layout | Fonction | Installer `twig/twig` ^3, `Flight::register('view', Twig\Environment)` avec `strict_variables`, helper `view()` qui affiche un fichier `.twig` | J1-01F | Tomefy | P1 | 10 | | | + app/config/twig.php · + app/helpers.php · ~ composer.json · ~ public/index.php |
| J1-02A | Layout | Affichage | `layout.twig` (blocs `title` et `content`) et `style.css` minimal | J1-02F | Tomefy | P1 | 10 | | | + app/views/layout.twig · + public/style.css |
| J1-03F | CSRF | Fonction | `CsrfMiddleware` appliqué à tous les POST, `csrf_field()` déclarée comme fonction Twig (`is_safe` html) | J1-02F | Tomefy | P1 | 15 | | | + app/middlewares/CsrfMiddleware.php · ~ app/helpers.php · ~ app/config/twig.php · ~ public/index.php |
| J1-04S | Inscription | SQL | `UserModel` : `findByEmail`, `create` (rôle `user` fixé) | ⚠ J1-11S, ⚠ J1-12F | Tomefy | P1 | 5 | | | + app/models/UserModel.php |
| J1-04F | Inscription | Fonction | Validation serveur, `password_hash`, e-mail unique, route GET/POST | J1-03F, J1-04S | Tomefy | P1 | 10 | | | + app/controllers/AuthController.php · ~ app/config/routes.php |
| J1-04A | Inscription | Affichage | Formulaire d'inscription, erreurs par champ | J1-02A, J1-04F | Tomefy | P1 | 5 | | | + app/views/auth/register.twig |
| J1-05F | Connexion | Fonction | Login/logout : `password_verify`, `session_regenerate_id`, message générique, session 30 min | J1-04F | Tomefy | P1 | 10 | | | ~ app/controllers/AuthController.php · ~ public/index.php · ~ app/config/routes.php |
| J1-05A | Connexion | Affichage | Formulaire de connexion, bouton Déconnexion | J1-05F | Tomefy | P1 | 5 | | | + app/views/auth/login.twig |
| J1-06S | Limite de tentatives | SQL | `UserModel` : incrémenter `failed_attempts`, poser `locked_until`, remettre à 0 | J1-05F | Tomefy | P2 | 5 | | | ~ app/models/UserModel.php |
| J1-06F | Limite de tentatives | Fonction | 5 échecs bloquent 15 min, même message d'erreur | J1-06S | Tomefy | P2 | 10 | | | ~ app/controllers/AuthController.php |
| J1-07F | Autorisation | Fonction | `AuthMiddleware` et `RoleMiddleware` (rôle minimum : `gestionnaire` ou `admin`) sur des groupes de routes, rôle relu en base | J1-05F | Tomefy | P1 | 15 | | | + app/middlewares/AuthMiddleware.php · + app/middlewares/RoleMiddleware.php · ~ app/config/routes.php |
| J1-07A | Autorisation | Affichage | Page 403 | J1-07F | Tomefy | P1 | 5 | | | + app/views/errors/403.twig |
| J1-08F | Navigation | Fonction | `HomeController`, variable `breadcrumb` passée à la vue, variables globales Twig `current_user` et `current_path`, route `/` | J1-07F | Tomefy | P1 | 5 | | | + app/controllers/HomeController.php · ~ app/config/twig.php · ~ app/config/routes.php |
| J1-08A | Navigation | Affichage | Menu selon le rôle (visiteur, `user`, `gestionnaire`, `admin`), lien actif, fil d'Ariane, page d'accueil | J1-08F, J1-02A | Tomefy | P1 | 6 | | | + app/views/partials/menu.twig · + app/views/partials/breadcrumb.twig · + app/views/home/index.twig · ~ app/views/layout.twig · ~ public/style.css |
| J1-09F | Pages d'erreur | Fonction | `Flight::map('notFound')` et `Flight::map('error')`, détail dans le log | J1-02F | Tomefy | P1 | 5 | | | ~ public/index.php |
| J1-09A | Pages d'erreur | Affichage | Pages 404 et 500 sans détail technique | J1-09F, J1-02A | Tomefy | P1 | 5 | | | + app/views/errors/404.twig · + app/views/errors/500.twig |
| J1-10S | Base SQLite | SQL | Vérifier `php -m`, créer `storage/database.sqlite` vide | — | Tsimbina | P1 | 5 | | ✔ | + storage/database.sqlite (local, non commité) |
| J1-11S | Schéma | SQL | `schema.sql` : 5 tables, `CHECK`, clés étrangères, index, import ; schéma du modèle dessiné | J1-10S | Tsimbina | P1 | 20 | | ✔ | + sql/schema.sql · + docs/schema.png |
| J1-12F | Configuration | Fonction | `config.php` (DSN) et `Flight::register('db', SimplePdo)` avec `PRAGMA foreign_keys = ON` | J1-10S, ⚠ J1-01F | Tsimbina | P1 | 5 | | ✔ | + app/config/config.php · ~ public/index.php |
| J1-13S | Seed | SQL | `seed.sql` : comptes, 8 dépenses, commentaires, historique | J1-11S, J1-12F | Tsimbina | P1 | 10 | | ✔ | + sql/seed.sql |
| J1-13S2 | Seed | SQL | Compléter : vrais hachages `password_hash()` (connexion possible), 30 dépenses dont le mois en cours ; retirer le rôle `visiteur` du `CHECK` et du seed | J1-13S | Tsimbina | P1 | 10 | | | ~ sql/seed.sql · ~ sql/schema.sql |
| J1-14F | Messages flash | Fonction | Helper `flash()` (visible jusqu'à la page suivante), lecture des messages par une fonction Twig `flash_messages()` | ⚠ J1-02F | Tsimbina | P1 | 5 | | | ~ app/helpers.php · ~ app/config/twig.php |
| J1-14A | Messages flash | Affichage | Partial Twig (`include` dans le layout) avec icône et texte | J1-14F, ⚠ J1-02A | Tsimbina | P1 | 5 | | | + app/views/partials/flash.twig · ~ app/views/layout.twig |
| J1-15S | Recherche des dépenses | SQL | `ExpenseModel::search()` : recherche, filtres, tri en liste blanche, `LIMIT/OFFSET`, `deleted_at IS NULL` | J1-13S | Tsimbina | P1 | 20 | | | + app/models/ExpenseModel.php |
| J1-16F | Liste | Fonction | `ExpenseController::index`, total filtré, route `/expenses` | J1-15S, ⚠ J1-02F | Tsimbina | P1 | 4 | | | + app/controllers/ExpenseController.php · ~ app/config/routes.php |
| J1-16A | Liste | Affichage | Tableau, badges avec texte, message « Aucune dépense » | J1-16F, ⚠ J1-02A | Tsimbina | P1 | 6 | | | + app/views/expenses/index.twig · ~ public/style.css |
| J1-17F | Filtres, tri, pagination | Fonction | Lecture des paramètres GET, listes blanches, calcul des pages | J1-16F | Tsimbina | P1 | 8 | | | ~ app/controllers/ExpenseController.php |
| J1-17A | Filtres, tri, pagination | Affichage | Barre de filtres, tri par colonne, pagination qui conserve l'URL | J1-16A, J1-17F | Tsimbina | P1 | 12 | | | + app/views/partials/filters.twig · + app/views/partials/pagination.twig · ~ app/views/expenses/index.twig · ~ public/style.css |
| J1-18F | Ajout d'une dépense | Fonction | `ExpenseController::create` et route GET | J1-16F, ⚠ J1-02F | Tsimbina | P1 | 3 | | | ~ app/controllers/ExpenseController.php · ~ app/config/routes.php |
| J1-18A | Ajout d'une dépense | Affichage | Formulaire : champs typés, date du jour, Annuler et Enregistrer | J1-18F, ⚠ J1-02A | Tsimbina | P1 | 7 | | | + app/views/expenses/create.twig |
| J1-19S | Création | SQL | `ExpenseModel::insert` | J1-15S | Tsimbina | P1 | 4 | | | ~ app/models/ExpenseModel.php |
| J1-19F | Création | Fonction | POST : validation (montant > 0, date non future), payeur pris dans la session, redirection | J1-19S, J1-18F, J1-14F, ⚠ J1-03F, ⚠ J1-05F | Tsimbina | P1 | 10 | | | ~ app/controllers/ExpenseController.php |
| J1-19A | Création | Affichage | Message par champ, saisie conservée, bouton « Envoi… » | J1-19F, J1-18A | Tsimbina | P1 | 6 | | | ~ app/views/expenses/create.twig · ~ public/style.css |
| J1-20 | Questions du jour | — | Répondre ensemble, commencer les pistes de recherche (étape 4 du suivi) | J1-09A, J1-19A | Tous | P1 | 10 | | | aucun |

**Temps théorique du jour par type** (minutes, tâches communes comprises)

| Type | Tomefy | Tsimbina |
|---|---|---|
| SQL | 10 | 69 |
| Fonction | 95 | 35 |
| Affichage | 36 | 36 |
| — | 10 | 10 |

**Synchronisation**

| Qui attend | Quoi | Livré par | En attendant |
|---|---|---|---|
| Tomefy (J1-04S) | Table `users` (J1-11S) et `Flight::db()` (J1-12F) | Tsimbina | Écrire `UserModel` sans l'exécuter |
| Tsimbina (J1-12F) | J1-01F poussé : autoload et `index.php` | Tomefy | Finir `schema.sql` |
| Tsimbina (J1-14F, J1-16F, J1-18F) | Twig installé, `twig.php` et helper `view()` (J1-02F) | Tomefy | Écrire le contrôleur sans le rendu |
| Tsimbina (J1-14A, J1-16A, J1-18A) | `layout.twig` et ses blocs (J1-02A) | Tomefy | Fichier `.twig` sans `extends` |
| Tsimbina (J1-19F) | `csrf_field()` (J1-03F) et `$_SESSION['user_id']` (J1-05F) | Tomefy | Faux `$_SESSION['user_id']` temporaire |

**Fini quand** : on s'inscrit, on se connecte, on ajoute une dépense, on la retrouve dans la liste filtrée. Un utilisateur qui tape une URL réservée au gestionnaire ou à l'administrateur reçoit 403, un visiteur est renvoyé vers la connexion. `/nimporte` affiche la page 404.

**Questions**
1. Pourquoi masquer le lien « Admin » dans le menu ne protège-t-il rien ?
2. Pourquoi le payeur doit-il venir de la session et pas d'un champ du formulaire ?
3. Pourquoi rediriger après un POST réussi ?

---

## Jour 2 : suppression, détail, tableau de bord, profil, e-mails, finitions

### Cahier des charges du jour

**Fonctionnalités**

- **Détail d'une dépense (Tomefy)** : informations, part de chacun, commentaires, historique, retour à la liste.
- **Suivi (Tomefy)** : commenter une dépense, la valider ou la contester (gestionnaire).
- **Suppression (Tomefy) et corbeille (Tsimbina)** : supprimer, restaurer et supprimer définitivement (gestionnaire).
- **Modification d'une dépense (Tomefy)** : corriger ses dépenses ; toutes pour le gestionnaire et l'administrateur.
- **Mot de passe oublié (Tomefy)** : recevoir un lien pour choisir un nouveau mot de passe, si le temps le permet (P3).
- **Tableau de bord (Tsimbina)** : total du mois, ma part, mon solde, graphique par catégorie, alerte, raccourcis.
- **Profil (Tsimbina)** : modifier son nom, ses préférences et son mot de passe ; son e-mail si le temps le permet (P3).
- **Colocataires, nos « clients » (Tsimbina)** : liste paginée, fiche, création, modification, rôle et suppression (administrateur).

**Règles métier**

| Règle | Énoncé | Prio | Tâches |
|---|---|---|---|
| R2-01 | Part = total du mois / nombre de membres. Solde = ce que j'ai payé moins ma part. | P1 | J2-08, J2-04A |
| R2-02 | Tout membre peut commenter. Seuls le `gestionnaire` et l'`admin` valident ou contestent. | P1 | J2-05 |
| R2-03 | Seuls le payeur, le `gestionnaire` et l'`admin` peuvent supprimer une dépense, après confirmation. | P1 | J2-01 |
| R2-04 | Une dépense supprimée va à la corbeille. Seuls le `gestionnaire` et l'`admin` la restaurent ou l'effacent définitivement. | P3 | J2-12 |
| R2-05 | La suppression définitive efface aussi les commentaires et l'historique. La trace reste dans `journal`. | P3 | J1-11S, J2-12S |
| R2-06 | Chaque commentaire, changement de statut et suppression est tracé avec son auteur et sa date. | P1 | J2-01S, J2-05 |
| R2-07 | Une dépense « à vérifier » depuis plus de 3 jours déclenche une alerte. | P3 | J2-09 |
| R2-08 | Un lien de réinitialisation est valable 1 heure et une seule fois. | P3 | J2-02 |
| R2-09 | Le changement de mot de passe exige l'ancien. Le rôle n'est pas modifiable depuis le profil. | P1 | J2-10F, J2-11 |
| R2-10 | Une nouvelle adresse e-mail ne remplace l'ancienne qu'après validation du lien. | P3 | J2-13 |
| R2-11 | Un identifiant de dépense inconnu affiche la page 404. | P1 | J2-03S, J2-04F |
| R2-12 | Le retour à la liste restaure les filtres et la page. | P2 | J2-06A |
| R2-13 | Seul l'`admin` voit la liste paginée et la fiche des colocataires. Un identifiant inconnu affiche la page 404. | P1 | J2-17 |
| R2-14 | Chaque changement de rôle est tracé dans `journal` avec son auteur et sa date. | P1 | J2-17F |
| R2-16 | Seul l'`admin` crée et modifie un colocataire (nom, e-mail, rôle). Le serveur valide les champs, l'e-mail reste unique. Il ne peut pas changer son propre rôle. | P1 | J2-20 |
| R2-17 | Seul l'`admin` supprime un colocataire, après confirmation. Refus s'il a des dépenses, des commentaires ou un historique, ou s'il s'agit de lui-même. | P1 | J2-21 |
| R2-15 | Seuls le payeur, le `gestionnaire` et l'`admin` peuvent modifier une dépense. Elle repasse « à vérifier » et la modification est tracée dans l'historique. | P1 | J2-18 |

| Écran | Description | Prio | Tâches |
|---|---|---|---|
| E2-01 | Confirmation de suppression | P1 | J2-01A |
| E2-02 | Mot de passe oublié et nouveau mot de passe | P3 | J2-02A |
| E2-03 | Détail d'une dépense avec commentaires et historique | P1 | J2-04A, J2-05A |
| E2-04 | Tableau de bord | P1 | J2-08, J2-09 |
| E2-05 | Profil, mot de passe, e-mail | P1 | J2-10, J2-11A, J2-13 |
| E2-06 | Corbeille (gestionnaire et administrateur) | P3 | J2-12A |
| E2-07 | Liste et fiche des colocataires (administrateur) | P1 | J2-17A |
| E2-09 | Formulaire d'un colocataire | P1 | J2-20A |
| E2-10 | Confirmation de suppression d'un colocataire | P1 | J2-21A |
| E2-08 | Modification d'une dépense | P1 | J2-18A |

### Réalisation

**À apprendre** : `JOIN` et problème N+1, suppression logique, transactions, agrégats SQL (`SUM`, `GROUP BY`), `Flight::json`, jetons à usage unique. Rappel : middlewares, `SimplePdo`, flash.

| ID | Fonctionnalité | Type | Tâche | Dépend de | Dev | Prio | Théo. | Réel | ✔ | Fichiers |
|---|---|---|---|---|---|---|---|---|---|---|
| J2-19 | Maquettes | — | Croquis des écrans principaux : liste, détail, formulaire, tableau de bord | — | Tomefy | P1 | 10 | | | + docs/maquettes.png |
| J2-01S | Suppression | SQL | `ExpenseModel::softDelete`, `JournalModel::add` | J1-07F, ⚠ J1-15S | Tomefy | P1 | 6 | | | ~ app/models/ExpenseModel.php · + app/models/JournalModel.php |
| J2-01F | Suppression | Fonction | Confirmation, POST, contrôle payeur, `gestionnaire` ou `admin`, routes | J2-01S, ⚠ J1-16F | Tomefy | P1 | 10 | | | ~ app/controllers/ExpenseController.php · ~ app/config/routes.php |
| J2-01A | Suppression | Affichage | Page de confirmation | J2-01F | Tomefy | P1 | 4 | | | + app/views/expenses/delete.twig |
| J2-02S | Mot de passe oublié | SQL | Table `tokens` ; `TokenModel` : créer (hash), trouver valide, consommer | J1-05F, ⚠ J1-11S | Tomefy | P3 | 7 | | | + app/models/TokenModel.php · ~ sql/schema.sql |
| J2-02F | Mot de passe oublié | Fonction | Demande, expiration 1 h, usage unique, lien dans `mails.log`, même réponse si e-mail inconnu | J2-02S | Tomefy | P3 | 10 | | | + app/controllers/PasswordController.php · ~ app/helpers.php · ~ app/config/routes.php |
| J2-02A | Mot de passe oublié | Affichage | Formulaires « oublié » et « nouveau mot de passe », lien sur la page de connexion | J2-02F, J1-05A | Tomefy | P3 | 8 | | | + app/views/auth/forgot.twig · + app/views/auth/reset.twig · ~ app/views/auth/login.twig |
| J2-03S | Détail | SQL | `ExpenseModel::findWithDetails()` : `JOIN`, sans requête dans une boucle | ⚠ J1-15S | Tomefy | P1 | 10 | | | ~ app/models/ExpenseModel.php |
| J2-04F | Détail | Fonction | `ExpenseController::show`, 404 si id inconnu, droit d'afficher Supprimer, route | J2-01F, J2-03S | Tomefy | P1 | 8 | | | ~ app/controllers/ExpenseController.php · ~ app/config/routes.php |
| J2-04A | Détail | Affichage | Infos, part de chacun, commentaires, historique | J2-04F, J1-02A | Tomefy | P1 | 12 | | | + app/views/expenses/show.twig · ~ public/style.css |
| J2-05S | Commentaires et statut | SQL | `CommentModel::add`, `HistoryModel::add`, changement de statut | J2-04F | Tomefy | P1 | 6 | | | + app/models/CommentModel.php · + app/models/HistoryModel.php · ~ app/models/ExpenseModel.php |
| J2-05F | Commentaires et statut | Fonction | Ajouter un commentaire, valider ou contester (`gestionnaire` ou `admin`), écrire l'historique | J2-05S | Tomefy | P1 | 8 | | | + app/controllers/CommentController.php · ~ app/controllers/ExpenseController.php · ~ app/config/routes.php |
| J2-05A | Commentaires et statut | Affichage | Formulaire de commentaire, boutons Valider et Contester | J2-04A, J2-05F | Tomefy | P1 | 6 | | | ~ app/views/expenses/show.twig |
| J2-18S | Modification | SQL | `ExpenseModel::update` (`updated_at`, statut remis à « à vérifier ») | J2-05S | Tomefy | P1 | 4 | | | ~ app/models/ExpenseModel.php |
| J2-18F | Modification | Fonction | `ExpenseController::edit` et `update` : contrôle payeur, `gestionnaire` ou `admin`, même validation que la création, historique, routes | J2-18S, ⚠ J1-19F | Tomefy | P1 | 8 | | | ~ app/controllers/ExpenseController.php · ~ app/config/routes.php |
| J2-18A | Modification | Affichage | Formulaire prérempli, bouton Modifier sur le détail | J2-18F, J2-05A, ⚠ J1-19A | Tomefy | P1 | 5 | | | + app/views/expenses/edit.twig · ~ app/views/expenses/show.twig |
| J2-06A | Retour à la liste | Affichage | Lien « Retour à la liste » qui restaure filtres et page | J2-04A, ⚠ J1-17A | Tomefy | P2 | 5 | | | ~ app/views/expenses/index.twig · ~ app/views/expenses/show.twig |
| J2-07 | Correction de bugs | — | Correction de bugs sur ses fonctionnalités | J2-18A | Tomefy | P2 | 10 | | | selon les bugs |
| J2-08S | Tableau de bord | SQL | Total du mois, ma part, mon solde (mêmes conditions que la liste) | J1-15S | Tsimbina | P1 | 8 | | | ~ app/models/ExpenseModel.php |
| J2-08F | Tableau de bord | Fonction | `DashboardController::index`, choix du mois, route | J2-08S, ⚠ J1-07F | Tsimbina | P1 | 6 | | | + app/controllers/DashboardController.php · ~ app/config/routes.php |
| J2-08A | Tableau de bord | Affichage | 3 indicateurs avec date et source | J2-08F | Tsimbina | P1 | 6 | | | + app/views/dashboard/index.twig |
| J2-09S | Graphique et alerte | SQL | Total par catégorie, nombre de dépenses « à vérifier » depuis plus de 3 jours | J2-08S | Tsimbina | P3 | 6 | | | ~ app/models/ExpenseModel.php |
| J2-09F | Graphique et alerte | Fonction | Route `/api/stats` protégée (`Flight::json`) | J2-09S, J2-08F | Tsimbina | P3 | 6 | | | ~ app/controllers/DashboardController.php · ~ app/config/routes.php |
| J2-09A | Graphique et alerte | Affichage | Barres CSS par catégorie, alerte, raccourcis | J2-08A, J2-09F, ⚠ J1-02A | Tsimbina | P3 | 8 | | | ~ app/views/dashboard/index.twig · ~ public/style.css |
| J2-10S | Profil | SQL | `UserModel::updateProfile` (nom, `per_page`) | ⚠ J1-07F | Tsimbina | P1 | 4 | | | ~ app/models/UserModel.php |
| J2-10F | Profil | Fonction | `ProfileController`, validation, aucun champ `role`, route | J2-10S, ⚠ J1-03F | Tsimbina | P1 | 6 | | | + app/controllers/ProfileController.php · ~ app/config/routes.php |
| J2-10A | Profil | Affichage | Formulaire de profil, lien dans le menu | J2-10F, ⚠ J1-08A | Tsimbina | P1 | 5 | | | + app/views/profile/index.twig · ~ app/views/partials/menu.twig |
| J2-11S | Mot de passe (profil) | SQL | `UserModel::updatePassword` | J2-10S | Tsimbina | P1 | 3 | | | ~ app/models/UserModel.php |
| J2-11F | Mot de passe (profil) | Fonction | Vérification de l'ancien mot de passe, route | J2-11S, J2-10F | Tsimbina | P1 | 5 | | | ~ app/controllers/ProfileController.php · ~ app/config/routes.php |
| J2-11A | Mot de passe (profil) | Affichage | Formulaire de changement de mot de passe | J2-11F, J2-10A | Tsimbina | P1 | 2 | | | ~ app/views/profile/index.twig |
| J2-12S | Corbeille | SQL | Lister, restaurer, supprimer définitivement (transaction + `journal`) | ⚠ J2-01S | Tsimbina | P3 | 8 | | | ~ app/models/ExpenseModel.php · ~ app/models/JournalModel.php |
| J2-12F | Corbeille | Fonction | `TrashController` : restaurer, supprimer, confirmation, routes `gestionnaire` | J2-12S, ⚠ J2-01F | Tsimbina | P3 | 7 | | | + app/controllers/TrashController.php · ~ app/config/routes.php |
| J2-12A | Corbeille | Affichage | Page de la corbeille, lien dans le menu du gestionnaire et de l'administrateur | J2-12F, ⚠ J1-08A | Tsimbina | P3 | 5 | | | + app/views/gestionnaire/trash.twig · ~ app/views/partials/menu.twig |
| J2-17S | Colocataires | SQL | `UserModel` : `findAll` paginé (sans `password_hash`), `count`, `find` | J2-10S | Tsimbina | P1 | 8 | | | ~ app/models/UserModel.php |
| J2-17F | Colocataires | Fonction | `UserController` : liste paginée, fiche, 404 si id inconnu, routes `admin` | J2-17S, ⚠ J1-07F | Tsimbina | P1 | 8 | | | + app/controllers/UserController.php · ~ app/config/routes.php |
| J2-17A | Colocataires | Affichage | Tableau paginé, fiche d'un colocataire, lien dans le menu de l'administrateur | J2-17F, ⚠ J1-08A | Tsimbina | P1 | 10 | | | + app/views/admin/users.twig · + app/views/admin/user.twig · ~ app/views/partials/menu.twig |
| J2-20S | Formulaire colocataire | SQL | `UserModel::updateUser` (nom, e-mail, rôle) ; la création réutilise `create` | J2-17S | Tsimbina | P1 | 4 | | | ~ app/models/UserModel.php |
| J2-20F | Formulaire colocataire | Fonction | Création et modification : validation serveur, rôle en liste blanche, refus de changer le sien, trace du rôle dans `journal` | J2-20S, J2-17F, ⚠ J2-01S | Tsimbina | P1 | 10 | | | ~ app/controllers/UserController.php · ~ app/config/routes.php |
| J2-20A | Formulaire colocataire | Affichage | Formulaire commun création et modification, erreurs par champ | J2-20F | Tsimbina | P1 | 7 | | | + app/views/admin/user_form.twig |
| J2-21S | Suppression colocataire | SQL | `UserModel` : `hasActivity`, `delete` | J2-17S | Tsimbina | P1 | 5 | | | ~ app/models/UserModel.php |
| J2-21F | Suppression colocataire | Fonction | POST après confirmation, refus si activité ou soi-même, trace dans `journal` | J2-21S, J2-17F, ⚠ J2-01S | Tsimbina | P1 | 7 | | | ~ app/controllers/UserController.php · ~ app/config/routes.php |
| J2-21A | Suppression colocataire | Affichage | Page de confirmation, bouton sur la fiche | J2-21F, J2-17A | Tsimbina | P1 | 4 | | | + app/views/admin/user_delete.twig · ~ app/views/admin/user.twig |
| J2-13S | Vérification d'e-mail | SQL | Jeton `verify`, `new_email`, confirmation de l'adresse | J2-10S, ⚠ J2-02S | Tsimbina | P3 | 8 | | | ~ app/models/TokenModel.php · ~ app/models/UserModel.php |
| J2-13F | Vérification d'e-mail | Fonction | Lien à l'inscription et au changement d'adresse, `VerifyController`, ancienne adresse active avant validation | J2-13S, ⚠ J2-02F, J2-10F | Tsimbina | P3 | 12 | | | ~ app/controllers/AuthController.php · + app/controllers/VerifyController.php · ~ app/controllers/ProfileController.php · ~ app/config/routes.php |
| J2-13A | Vérification d'e-mail | Affichage | Champ « nouvelle adresse », message « en attente de validation » | J2-13F, J2-10A | Tsimbina | P3 | 5 | | | ~ app/views/profile/index.twig |
| J2-14 | Test croisé | — | Attaquer les écrans de l'autre avec le tableau « Couverture des besoins » | J2-07, J2-20A, J2-21A | Tous | P1 | 20 | | | aucun |
| J2-15 | README et démo | — | `README.md` et répétition de la démo | J2-14 | Tous | P1 | 10 | | | + README.md |
| J2-16 | Questions du jour | — | Répondre ensemble, compléter les pistes de recherche (étape 4 du suivi) | J2-15 | Tous | P1 | 10 | | | aucun |

**Temps théorique du jour par type** (minutes, tâches communes comprises, hors P3)

| Type | Tomefy | Tsimbina |
|---|---|---|
| SQL | 26 | 32 |
| Fonction | 34 | 42 |
| Affichage | 32 | 34 |
| — | 60 | 40 |

**Synchronisation**

| Qui attend | Quoi | Livré par | En attendant |
|---|---|---|---|
| Tomefy (J2-01S, J2-03S) | `ExpenseModel.php` (J1-15S) | Tsimbina | Écrire les méthodes dans un fichier à part, à copier ensuite |
| Tomefy (J2-01F) | `ExpenseController.php` (J1-16F) | Tsimbina | Écrire les actions dans un fichier à part, à copier ensuite |
| Tsimbina (J2-09A) | `style.css` (J1-02A) | Tomefy | Déjà livré le jour 1 |
| Tomefy (J2-02S) | `schema.sql` (J1-11S) | Tsimbina | Déjà livré le jour 1 |
| Tomefy (J2-18F, J2-18A) | Validation et formulaire de création (J1-19F, J1-19A) | Tsimbina | Déjà livrés le jour 1 |
| Tomefy (J2-06A) | Filtres de la liste (J1-17A) | Tsimbina | Lien sans paramètres |
| Tsimbina (J2-08F, J2-10S, J2-17F) | Middlewares (J1-07F) | Tomefy | Route sans protection, ajoutée après |
| Tsimbina (J2-10F) | `CsrfMiddleware` (J1-03F) | Tomefy | Déjà appliqué à tous les POST |
| Tsimbina (J2-10A, J2-12A, J2-17A) | `menu.twig` (J1-08A) | Tomefy | Lien posé à la main dans la page |
| Tsimbina (J2-12S, J2-12F) | `softDelete` (J2-01S) et routes (J2-01F) | Tomefy | Faire J2-08 à J2-11 d'abord ; remplir `deleted_at` à la main pour tester |
| Tsimbina (J2-20F, J2-21F) | `JournalModel::add` (J2-01S) | Tomefy | Écrire sans la trace, ajoutée après |
| Tsimbina (J2-13S, J2-13F) | `TokenModel` (J2-02S) et helper de jetons (J2-02F) | Tomefy | Convenir des signatures `createToken()` et `consumeToken()` |
| Tous (J2-14) | Les deux parties poussées | Les deux | Relire le tableau « Couverture des besoins » |

**Fini quand** : depuis une base vide (`schema.sql` + `seed.sql`), la démo passe sans erreur : dépense commentée, modifiée, supprimée, liste des colocataires paginée, colocataire créé, modifié puis supprimé par l'administrateur, total du tableau de bord identique au total de la liste pour le même mois (hors dépenses contestées).

**Questions**
1. Quand préférer la suppression logique à la suppression définitive, et quel est son coût sur les requêtes ?
2. Pourquoi stocker le hachage du jeton et pas le jeton lui-même ?
3. Pourquoi stocker un montant en centimes (`INTEGER`) et pas en `REAL` ?

---

## Fichiers touchés par plusieurs développeurs

| Fichier | Qui y touche | Tâches |
|---|---|---|
| `app/config/routes.php` | Tomefy, Tsimbina | J1-01F, J1-04F, J1-05F, J1-07F, J1-08F, J1-16F, J1-18F, J2-01F, J2-02F, J2-04F, J2-05F, J2-18F, J2-08F, J2-09F, J2-10F, J2-11F, J2-12F, J2-17F, J2-20F, J2-21F, J2-13F |
| `app/config/twig.php` | Tomefy, Tsimbina | J1-02F, J1-03F, J1-08F, J1-14F |
| `app/controllers/AuthController.php` | Tomefy, Tsimbina | J1-04F, J1-05F, J1-06F, J2-13F |
| `app/controllers/ExpenseController.php` | Tomefy, Tsimbina | J1-16F, J1-17F, J1-18F, J1-19F, J2-01F, J2-04F, J2-05F, J2-18F |
| `app/helpers.php` | Tomefy, Tsimbina | J1-02F, J1-03F, J1-14F, J2-02F |
| `app/models/ExpenseModel.php` | Tomefy, Tsimbina | J1-15S, J1-19S, J2-01S, J2-03S, J2-05S, J2-18S, J2-08S, J2-09S, J2-12S |
| `app/models/JournalModel.php` | Tomefy, Tsimbina | J2-01S, J2-12S |
| `app/models/TokenModel.php` | Tomefy, Tsimbina | J2-02S, J2-13S |
| `app/models/UserModel.php` | Tomefy, Tsimbina | J1-04S, J1-06S, J2-10S, J2-11S, J2-17S, J2-20S, J2-21S, J2-13S |
| `app/views/expenses/index.twig` | Tomefy, Tsimbina | J1-16A, J1-17A, J2-06A |
| `app/views/layout.twig` | Tomefy, Tsimbina | J1-02A, J1-08A, J1-14A |
| `app/views/partials/menu.twig` | Tomefy, Tsimbina | J1-08A, J2-10A, J2-12A, J2-17A |
| `public/index.php` | Tomefy, Tsimbina | J1-01F, J1-02F, J1-03F, J1-05F, J1-09F, J1-12F |
| `public/style.css` | Tomefy, Tsimbina | J1-02A, J1-08A, J1-16A, J1-17A, J1-19A, J2-04A, J2-09A |
| `sql/schema.sql` | Tomefy, Tsimbina | J1-11S, J1-13S2, J2-02S |

## CRUD par entité

| Entité | Création | Lecture | Modification | Suppression |
|---|---|---|---|---|
| Dépense | J1-18, J1-19 | J1-15, J1-16, J2-04 | J2-18 | J2-01, J2-12 |
| Commentaire | J2-05 | J2-04 | non prévu : un commentaire ne se modifie pas | non prévu : effacé avec sa dépense |
| Compte (colocataire) | J1-04, J2-20 | J2-10, J2-17 | J2-10, J2-11, J2-13, J2-20 | J2-21 |

## Bonus P3

À découper en tâches avant de commencer.

- Remboursements entre colocataires, et calcul « qui doit combien à qui ».
- Photo du ticket de caisse jointe à une dépense.
- Choix de la langue (français/anglais) dans le profil.
- Notifications des nouveaux commentaires, avec préférence pour les désactiver.
- Recherche en direct en JavaScript avec délai (debounce) de 300 ms.
- Authentification de l'API par JWT avec expiration, secret dans `config.php`.


## Récapitulatif du temps

| Jour | Tomefy théo. | Tomefy réel | Écart | Tsimbina théo. | Tsimbina réel | Écart |
|---|---|---|---|---|---|---|
| J1 | 151 | | | 150 | | |
| J2 | 152 | | | 148 | | |
| **Total** | 303 | | | 298 | | |

## Journal des dépassements

| ID | Dev | Temps passé | Ce qui bloquait | Ce qui a débloqué |
|---|---|---|---|---|
| | | | | |

## Pièges fréquents

| Symptôme | Cause probable |
|---|---|
| `could not find driver` | Extension `pdo_sqlite` absente : installer `php-pdo` (Fedora : `sudo dnf install php-pdo`) |
| `SQLSTATE[HY000] [14] unable to open database file` | Dossier `storage/` absent ou sans droit d'écriture, ou chemin du DSN faux |
| `SQLSTATE[HY000]: General error: 8 attempt to write a readonly database` | Fichier ou dossier `storage/` en lecture seule |
| `SQLSTATE[HY000]: General error: 1 no such table` | `schema.sql` non importé dans CE fichier `storage/database.sqlite` |
| `FOREIGN KEY constraint failed` | Insertion d'une clé étrangère inexistante : insérer d'abord la ligne parente |
| `ON DELETE CASCADE` sans effet | `PRAGMA foreign_keys = ON` oublié à la connexion |
| `near "LIMIT": syntax error` avec `PRAGMA` | `fetchRow()` ajoute `LIMIT 1` : utiliser `runQuery()` pour un `PRAGMA` |
| `database is locked` | Deux processus écrivent en même temps : fermer le shell `sqlite3` ouvert |
| `Class "App\controllers\..." not found` | Casse du namespace différente du dossier, ou `composer dump-autoload` oublié |
| `Cannot modify header information - headers already sent` | Sortie avant `session_start()` ou avant une redirection |
| `Class "Twig\Environment" not found` | `composer install` oublié après avoir récupéré le commit de J1-02F |
| `Unable to find template "..." (looked into: ...)` | Chemin du `FilesystemLoader` faux, ou extension `.twig` oubliée dans `extends` ou `include` |
| `Variable "..." does not exist` | Variable non passée à `view()` (`strict_variables` actif) : la passer, ou utiliser `\|default('')` |
| `Unknown "csrf_field" function` | Fonction PHP non déclarée dans `app/config/twig.php` (`TwigFunction`) |
| Le champ CSRF s'affiche en texte dans la page | `is_safe` html oublié sur la fonction Twig |
| `A template that extends another one cannot include content outside Twig blocks` | HTML écrit hors d'un `block` dans une vue qui utilise `extends` |
| `<?= ... ?>` non interprété dans la page | Twig n'exécute pas le PHP : écrire `{{ ... }}` |
| La page continue après `Flight::redirect` | `return;` manquant dans la route, `exit;` manquant dans un middleware |
| 404 sur toutes les routes | Serveur lancé sans `-t public` |
| `SQLSTATE[42000]` près de `LIMIT` | Valeurs de `LIMIT/OFFSET` passées en chaînes : les convertir avec `(int)` et les insérer dans le SQL |
| La session se vide à chaque page | `session_start()` absent de `public/index.php` |

## Couverture des besoins

| Besoin | Tâches | Pièges à vérifier au test croisé |
|---|---|---|
| 1. Authentification | J1-04, J1-05, J1-06, J2-02, J2-13 | mot de passe haché, expiration, erreur générique, limite, aucun secret dans git |
| 2. Autorisation | J1-07, J2-01, J2-04, J2-05, J2-17, J2-18, J2-20, J2-21 | contrôle serveur, rôle lu en base, dépense d'autrui non supprimable par un utilisateur, chaque ligne du tableau « Rôles et droits » testée avec les 4 rôles |
| 3. Navigation | J1-02, J1-08, J1-09 | menu par rôle, retour possible, aucun lien mort, état dans l'URL |
| 4. Liste | J1-15, J1-16, J1-17, J2-17 | pagination SQL, tri global, liste vide, filtres conservés |
| 5. Détail | J2-03, J2-04, J2-05, J2-06 | id inexistant, pas de N+1, `password_hash` jamais affiché, URL partageable |
| 6. Formulaire | J1-18, J1-19, J2-18, J2-20 | validation serveur, message précis, pas de double envoi, saisie conservée, aucun `\|raw` sur une saisie |
| 7. Suppression | J2-01, J2-12, J2-21 | confirmation, cascade, droit vérifié, restauration |
| 8. Tableau de bord | J2-08, J2-09 | 3 indicateurs, date et source, totaux cohérents |
| 9. Profil | J2-10, J2-11, J2-13 | ancien mot de passe exigé, rôle non modifiable, préférences en base |
| 10. Retour utilisateur | J1-09, J1-14, J1-16, J1-19 | pas d'erreur technique, texte en plus de la couleur, retour après chaque action |
