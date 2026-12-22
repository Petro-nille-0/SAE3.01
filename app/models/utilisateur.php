<?php
declare(strict_types=1);

// Modèle « Utilisateur » : utilisateur connecté.

/** Utilisateur connecté (le mot de passe n'est jamais lu). */
function utilisateur_courant(): ?array
{
    $st = db()->prepare(
        'SELECT id_utilisateur, nom_utilisateur, prenom_utilisateur, email_utilisateur, role_utilisateur,
                date_creation_compte, compte_actif
         FROM utilisateur WHERE id_utilisateur = ?'
    );
    $st->execute([USER_ID_COURANT]);
    $ligne = $st->fetch();
    return $ligne === false ? null : $ligne;
}
