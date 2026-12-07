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

Comptes de démonstration (mot de passe `coloc123`) : `admin@coloc.mg`, `gestion@coloc.mg`, `membre1@coloc.mg`. La page de connexion reste à créer.

### Lancer le serveur

```bash
php -S localhost:8000 -t public
```

Ouvrir <http://localhost:8000/hello>.
