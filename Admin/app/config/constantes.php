<?php
// Valeurs réellement stockées dans la base. À VÉRIFIER avec ces requêtes (elles ne renvoient pas de données personnelles) :
//   SELECT DISTINCT role_utilisateur  FROM UTILISATEUR;
//   SELECT DISTINCT compte_actif      FROM UTILISATEUR;
//   SELECT DISTINCT consentement_rgpd FROM UTILISATEUR;
// puis adapter les valeurs ci-dessous si elles diffèrent.

const ROLE_ADMIN = 'admin';   // valeur de role_utilisateur pour un administrateur
const VAL_OUI    = 'OUI';     // valeur écrite pour "compte actif" / "consentement donné"
const VAL_NON    = 'NON';     // valeur écrite pour "compte inactif" / "pas de consentement"

// clé stockée en base => libellé affiché (les rôles inconnus présents en base sont ajoutés automatiquement)
const ROLES_LIBELLES = [
    'participant' => 'Participant',
    'chercheur'   => 'Enseignant-chercheur',
    'ingenieur'   => 'Gestionnaire / Ingénieur',
    'responsable' => 'Responsable d’équipe',
    'directeur'   => 'Directeur de laboratoire',
    'admin'       => 'Administrateur',
];

// Fragments SQL tolérants à la casse (lecture seulement)
const SQL_ACTIF        = "LOWER(compte_actif) IN ('oui','o','1','actif','true','vrai')";
const SQL_CONSENTEMENT = "LOWER(consentement_rgpd) IN ('oui','o','1','true','vrai')";

// Valeur écrite dans EXPERIMENTATION.statut_exp pour une expérimentation archivée (valeurs existantes : en_cours, planifiee, terminee)
const STATUT_EXP_ARCHIVE = 'archivee';

// Domaine « anonyme » : un compte anonymisé reçoit un courriel de ce domaine
const DOMAINE_ANONYME = 'anonyme.invalid';

// Page d'accueil après connexion, par rôle : nom de route (voir app/config/routes.php).
// Les autres rôles seront ajoutés par les autres modules.
const ACCUEIL_PAR_ROLE = [
    'admin' => 'tableau-de-bord',
];

// Clé de chiffrement des secrets (mots de passe/jetons des interfaces externes).
// EN PRODUCTION : définir la variable d'environnement SAE_APP_KEY (valeur longue et aléatoire).
const CLE_APPLICATION_DEFAUT = 'changez-moi-en-production';

// Valeurs par défaut des paramètres (table PARAMETRE)
const PARAMETRES_DEFAUT = [
    'app.nom'                    => 'UMLAB',
    'app.langue_defaut'          => 'fr',
    'app.theme_defaut'           => 'mode-clair',
    'app.langues'                => 'fr,en',
    'inscr.validation_defaut'    => '1',
    'inscr.max_actives'          => '3',
    'inscr.delai_annulation_h'   => '24',
    'inscr.age_min'              => '18',
    'inscr.consentement_obligatoire' => '1',
    'retrib.types'               => 'bon_achat,virement',
    'retrib.validation_manuelle' => '1',
    'retrib.delai_envoi_j'       => '15',
    'rgpd.conservation_mois'     => '6',
    'rgpd.inactivite_mois'       => '24',
    'rgpd.archivage_mois'        => '12',
];

const TYPES_RETRIBUTION = [   // valeurs de EXPERIMENTATION.type_retribution (hors « aucune »)
    'bon_achat' => 'Bon d’achat / coupon',
    'virement'  => 'Virement',
    'credits'   => 'Crédits (ECTS / points)',
];

const LANGUES_APP = ['fr' => 'Français', 'en' => 'English'];
