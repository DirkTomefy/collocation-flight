**Cahier de charge : CollocationFlight**

Application web de gestion d'une colocation : colocataires, produits et commandes d'achats communs.

**Rôles**

- **Visiteur** : personne non connectée.
- **Utilisateur** : membre de la colocation qui saisit les commandes.
- **Gestionnaire** : responsable de l'activité (produits, suppressions, tableau de bord).
- **Administrateur** : responsable des comptes et des rôles. Il a aussi les droits du gestionnaire.

**Droits par rôle**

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

Un administrateur ne peut pas changer son propre rôle. Toute inscription crée un utilisateur.

**Données** : utilisateur, colocataire, catégorie, produit, commande, ligne de commande. Un colocataire passe plusieurs commandes ; une commande contient plusieurs lignes ; chaque ligne concerne un produit.

**Niveaux de réalisation**

| Niveau (PDF) | Contenu | Priorité |
|---|---|---|
| 1, socle | Inscription, connexion, rôles, colocataires (liste, détail, formulaire, suppression) | P1 |
| 2, complet | Produits et commandes, tri, recherche, filtres, tableau de bord, profil | P1 |
| 3, avancé | Mot de passe oublié, historique, corbeille, journal des actions | P3 |

**Fonctionnalités**

- **Compte (Tomefy)** : s'inscrire, se connecter, se déconnecter.
- **Accès et navigation (Tomefy)** : pages protégées, menu selon le rôle, page d'accueil, pages 403, 404 et 500.
- **Colocataires (Tsimbina)** : liste paginée avec recherche et tri, fiche, création, modification, suppression.
- **Retour utilisateur (Tsimbina)** : messages de succès et d'erreur, liste vide, état d'envoi.
- **Commandes (Tomefy)** : liste filtrée, détail, création avec plusieurs lignes, statut, suppression.
- **Produits (Tsimbina)** : liste filtrée, création, modification, suppression.
- **Tableau de bord (Tsimbina)** : dépenses du mois, commandes en cours, graphique des dépenses par produit.
- **Profil (Tsimbina)** : modifier son nom et son mot de passe.
- **Comptes et rôles (Tsimbina)** : lister les comptes, changer un rôle.
- **Niveau 3, si le temps le permet** : mot de passe oublié, historique, corbeille, journal des actions.
