# SAE 3.01 – Architecture MVC

```
public/        Racine web (DocumentRoot). Points d'entrée minces + css/ + uploads/
app/
  bootstrap.php  Chargement de la config, de la session, des modèles et des aides de vue
  config/        Constantes (BDD, utilisateur courant, ressources, images)
  core/          database.php (PDO), http.php (redirections, flash, POST), helpers.php (dates, e()), contexte.php (thème, expérimentation courante)
  models/        Accès aux données, une entité par fichier (experimentation, creneau, inscription, retribution, document, message, statistique, utilisateur, notification, equipe)
  controllers/   Une page = un contrôleur : lecture des formulaires, appels aux modèles, préparation des variables
  views/         layout.php + composants.php (gabarit et composants) et pages/ (HTML de chaque page)
database/      migration.sql
```

Flux d'une requête : `public/planning.php` → `app/bootstrap.php` → `app/controllers/planning.php` → `app/views/pages/planning.php`.
Les URLs n'ont pas changé (`planning.php?id=EXP01`), mais le site se lance depuis `public/`.

Les contrôleurs et les vues partagent la même portée (variables communes) : une vue peut lire les variables préparées par son contrôleur.
