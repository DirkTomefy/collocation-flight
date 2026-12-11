# Tp collocation membre : 
ETU003948 : DirkTomefy
ETU003911 : Tsimbina

## Installation

### Prérequis

- PHP 8.2 ou plus (le projet est développé avec PHP 8.5.13)
- Extensions PHP : `pdo_sqlite` et `mbstring`
- Composer 2
- La commande `sqlite3`
- Git

Sur Fedora :

```bash
sudo dnf install php-cli php-pdo php-mbstring composer sqlite git
```

Vérifier :

```bash
php -v
composer --version
php -m | grep -E 'pdo_sqlite|mbstring'
```

### Récupérer le projet

```bash
git clone https://github.com/DirkTomefy/collocation-flight.git
cd collocation-flight
composer install
```

`composer install` installe Flight et Twig dans `vendor/`. Le relancer quand `composer.lock` change.

### Créer la base de données

La commande `rm` efface la base locale et toutes ses données.

```bash
mkdir -p storage
rm -f storage/database.sqlite
sqlite3 storage/database.sqlite < sql/schema.sql
sqlite3 storage/database.sqlite < sql/seed.sql
```

Comptes de démonstration (mot de passe `coloc123`) :

| E-mail | Rôle |
|---|---|
| `admin@coloc.mg` | admin : tout, dont la corbeille |
| `gestion@coloc.mg` | gestionnaire : colocataires, produits, commandes, tableau de bord, liste des comptes |
| `membre1@coloc.mg` | user : produits en lecture, ses commandes |
| `membre2@coloc.mg` | user |

Chaque compte connecté peut modifier son profil et son mot de passe (`/profile`).

### Mettre à jour une base existante

Pour garder ses données, ne pas relancer `schema.sql`. Copier d'abord la base :

```bash
cp storage/database.sqlite ~/database-sauvegarde.sqlite
```

Puis lancer, dans cet ordre, seulement les scripts jamais passés sur cette base :

| Script dans `sql/migrate/` | Ajoute |
|---|---|
| `migrate_statuses.sql` | les statuts draft, validated, delivered, cancelled |
| `soft_delete.sql` | la colonne `estValide` des colocataires |
| `customer_order_counts.sql` | la vue du nombre de commandes |
| `migrate_tokens.sql` | les jetons de mot de passe oublié |
| `migrate_reset_requests.sql` | la limite des demandes de mot de passe |
| `migrate_deleted_at.sql` | `deleted_at`, à la place de `estValide` |
| `migrate_stock.sql` | le stock des produits et son historique |
| `migrate_email_verification.sql` | la vérification de l'adresse e-mail et le type des jetons |
| `migrate_verification_requests.sql` | la limite des renvois de vérification |
| `migrate_audit_logs.sql` | le journal des actions sensibles |

```bash
sqlite3 -bail storage/database.sqlite < sql/migrate/migrate_stock.sql
```

### Lancer le serveur

```bash
php -S localhost:8000 -t public
```

Ouvrir <http://localhost:8000/>.

## E-mails

L'envoi est simulé : aucun e-mail ne part. Les messages, dont les liens, sont écrits dans `storage/mails.log`. À l'inscription, un lien de vérification de l'adresse (24 heures, une seule fois) y est ajouté. Tant que l'adresse n'est pas vérifiée, l'accès aux pages et actions de l'application est bloqué ; la page dédiée de vérification permet de renvoyer le lien (au maximum 3 demandes par adresse et par heure) ou de se déconnecter. Le lien de mot de passe oublié est valable 1 heure, une seule fois, avec 3 demandes par adresse et par heure.

L'adresse utilisée dans les liens est `app.url` dans `app/config/config.php`. La changer si le serveur tourne sur un autre port.

## Suppression

Supprimer remplit `deleted_at` : l'élément disparaît des listes sans être effacé. Un produit déjà commandé ne peut pas être supprimé. L'administrateur efface définitivement depuis `/admin/trash`, sauf les éléments liés à des commandes ou à un historique de stock.
