**Cahier de charge**

**Rôles**

- **Visiteur** : personne non connectée.
- **Utilisateur** : colocataire qui saisit ses dépenses.
- **Gestionnaire** : colocataire qui contrôle les dépenses et gère la corbeille.
- **Administrateur** : colocataire responsable des comptes et des rôles. Il a aussi les droits du gestionnaire.

**Droits par rôle**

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

Un administrateur ne peut pas changer son propre rôle. Toute inscription crée un utilisateur.

**Fonctionnalités**

- **Compte (Tomefy)** : s'inscrire, se connecter, se déconnecter.
- **Accès et navigation (Tomefy)** : pages protégées, menu selon les 4 rôles, fil d'Ariane, page d'accueil, pages 403, 404 et 500.
- **Liste des dépenses (Tsimbina)** : consulter, rechercher, filtrer par catégorie, mois et payeur, trier, paginer, voir le total.
- **Ajout d'une dépense (Tsimbina)** : libellé, montant, catégorie, date, note facultative.
- **Retour utilisateur (Tsimbina)** : messages de succès et d'erreur, message de liste vide, état d'envoi.
- **Détail d'une dépense (Tomefy)** : informations, part de chacun, commentaires, historique, retour à la liste.
- **Suivi (Tomefy)** : commenter une dépense, la valider ou la contester (gestionnaire).
- **Suppression (Tomefy) et corbeille (Tsimbina)** : supprimer ; restaurer et supprimer définitivement (gestionnaire) si le temps le permet.
- **Modification d'une dépense (Tomefy)** : corriger ses dépenses ; toutes pour le gestionnaire et l'administrateur.
- **Mot de passe oublié (Tomefy)** : recevoir un lien pour choisir un nouveau mot de passe, si le temps le permet.
- **Tableau de bord (Tsimbina)** : total du mois, ma part, mon solde, graphique par catégorie, alerte, raccourcis.
- **Profil (Tsimbina)** : modifier son nom, ses préférences et son mot de passe ; son e-mail si le temps le permet.
- **Colocataires, nos « clients » (Tsimbina)** : liste paginée, fiche, création, modification, rôle et suppression (administrateur).
