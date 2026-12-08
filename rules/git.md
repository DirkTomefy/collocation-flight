# Règles Git du projet

On garde les choses simples : `main` contient toujours une version stable, `dev` sert à travailler, et chaque fonctionnalité a sa propre branche.

## 1. Les deux branches principales

- **`main`** : c'est la version stable du projet. On n'y fait jamais de commit directement.
- **`dev`** : c'est là que se fait le développement. Quand une version est prête et stable, `dev` est fusionnée dans `main`.

## 2. Une branche par fonctionnalité

Pour chaque nouvelle fonctionnalité, on crée une branche à partir de `dev`, nommée `feature/xxxx` (par exemple `feature/login-utilisateur`). Une fois la fonctionnalité terminée, on la fusionne dans `dev`.

## 3. Les commits

On fait un commit à chaque modification, et le message commence toujours par un préfixe qui indique le type de changement :

- **`feat:`** pour ajouter quelque chose, par exemple `feat: ajouter la page de connexion`
- **`fix:`** pour corriger un bug, par exemple `fix: corriger le calcul du total`
- **`doc:`** pour la documentation, par exemple `doc: mettre à jour le README`

## En résumé

```
feature/xxxx  ──>  dev  ──>  main
```