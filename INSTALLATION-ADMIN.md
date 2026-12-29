# Installation et utilisation

## 0. Où est quoi
```
SAE3.01/
├── public/       ce que voit le navigateur : index.php (point d'entrée), css/, image/
├── app/
│   ├── models/       M : requêtes SQL et règles métier (Utilisateur, Role, Journal, Rgpd…)
│   ├── controllers/  C : reçoivent la demande, appellent les modèles, choisissent la vue
│   ├── views/        V : HTML uniquement, un fichier View<Page>.php par page
│   ├── core/         le moteur (routeur, base des contrôleurs, connexion BDD, fonctions utiles)
│   └── config/       constantes, accès à la base, table des routes (routes.php)
├── sql/admin.sql     tables de la partie administrateur
└── outils/definir-mot-de-passe.php   définit le mot de passe d'un compte (ligne de commande)
```
Chemin d'une page : `public/index.php` → `app/config/routes.php` → contrôleur → modèle(s) → vue.

## 1. Placer le projet
Copier le dossier `SAE3.01` dans `htdocs` (XAMPP) ou `www` (WAMP).

Adresse du site : **http://localhost/SAE3.01/** (redirige vers `public/index.php`).
Aucune URL n'est écrite en dur : le dossier peut avoir un autre nom ou être servi depuis un sous-dossier.

## 2. Base de données
```
mysql -u root <votre_base> < sae.sql        # votre schéma existant
mysql -u root <votre_base> < sql/admin.sql  # une seule fois
```
`admin.sql` crée JOURNAL, PARAMETRE, LIBELLE, ROLE_APP, PERMISSION, ROLE_PERMISSION, SERVICE_EXTERNE, DEMANDE_RGPD,
passe `UTILISATEUR.mot_de_passe_hash` en `VARCHAR(255)` et ajoute `MODELE_EXPERIMENTATION.statut_modele`.

Nom de la base et identifiants : `app/config/database.php` (ou variables d'environnement
`SAE_DB_HOST`, `SAE_DB_PORT`, `SAE_DB_NAME`, `SAE_DB_USER`, `SAE_DB_PASS`).
`SAE_APP_KEY` : clé de chiffrement des secrets des interfaces externes (**à définir en production**).

## 3. Premier mot de passe administrateur
Les mots de passe de `sae.sql` sont factices. En ligne de commande :
```
php outils/definir-mot-de-passe.php U05 "UnMotDePasseSolide"
```
Connexion sur `http://localhost/SAE3.01/` avec le **courriel ou l'identifiant** (`U05`) et ce mot de passe.

## 4. Ajouter une page (pour les autres modules)
1. **Modèle** (`app/models/`) : les requêtes SQL et les règles métier ; lever `RuntimeException` pour un refus lisible.
2. **Contrôleur** (`app/controllers/`, hérite de `Controller`) : `$this->admin()` pour réserver l'accès, lire `$_GET`/`$_POST`,
   appeler les modèles, puis `$this->vue('ViewMaPage', $donnees, ['titre' => …, 'css' => […]])`.
3. **Vue** (`app/views/ViewMaPage.php`) : uniquement du HTML et des boucles simples (`h()` pour tout texte affiché).
4. **Route** : une ligne dans `app/config/routes.php`  ( `'ma-page' => ['MonController', 'index']` ) → `index.php?page=ma-page`.

Outils disponibles partout : `url('page', ['id' => 1])`, `asset('css/style.css')`, `h()`, `csrf_champ()` / `csrf_verifier()`,
`flash()`, `Journal::ecrire('type', 'Action')`, `Role::aPermission($role, 'code')`, `Parametre::get('cle')`, `Parametre::libelle('cle', 'défaut')`.
Le numéro de page d'une liste s'appelle `p` (`page` est le nom de la route).
`ACCUEIL_PAR_ROLE` (`app/config/constantes.php`) : ajouter la page d'accueil de chaque rôle pour qu'il puisse se connecter.
