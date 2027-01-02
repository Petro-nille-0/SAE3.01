<?php
// Table de routage : ?page=<nom>  =>  [Contrôleur, méthode].
// Pour ajouter une page : créer le contrôleur, la vue, puis ajouter une ligne ici.
return [
    'connexion'              => ['AuthController', 'connexion'],
    'deconnexion'            => ['AuthController', 'deconnexion'],
    'mot-de-passe-oublie'    => ['AuthController', 'motDePasseOublie'],

    'tableau-de-bord'        => ['TableauDeBordController', 'index'],
    'notifications'          => ['NotificationController', 'index'],

    'utilisateurs'           => ['UtilisateurController', 'index'],
    'roles'                  => ['RoleController', 'index'],
    'parametres'             => ['ParametreController', 'index'],
    'modeles'                => ['ModeleController', 'index'],
    'interfaces'             => ['InterfaceController', 'index'],

    'journaux'               => ['JournalController', 'index'],
    'journaux-export'        => ['JournalController', 'exporter'],

    'rgpd'                   => ['RgpdController', 'index'],
    'rgpd-registre'          => ['RgpdController', 'registre'],
];
