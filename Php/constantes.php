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

function libelle_role(?string $r): string
{
    if ($r === null || $r === '') {
        return '—';
    }
    foreach (ROLES_LIBELLES as $cle => $lib) {
        if (strtolower($cle) === strtolower($r)) {
            return $lib;
        }
    }
    return $r;
}

function est_actif(?string $v): bool
{
    return in_array(strtolower((string) $v), ['oui', 'o', '1', 'actif', 'true', 'vrai'], true);
}
