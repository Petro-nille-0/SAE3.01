<?php
declare(strict_types=1);

// Modèle « Rétribution » : attribution et envoi des rétributions aux participants.

const EXP_TYPES_RETRIBUTION = [
    'aucune'    => 'Aucune rétribution',
    'bon_achat' => 'Bon d’achat',
    'virement'  => 'Virement',
    'credits'   => 'Crédits',
];

/** Attribue la rétribution prévue à un participant présent. Renvoie un message d'erreur ou null. */
function attribuer_retribution(string $id, array $exp): ?string
{
    $type = (string) ($exp['type_retribution'] ?? 'aucune');
    if ($type === '' || $type === 'aucune') {
        return 'Cette expérimentation n’est pas rétribuée.';
    }
    $ins = inscription_par_id($id, (string) $exp['id_exp']);
    if ($ins === null || $ins['statut_inscription'] !== 'validee' || $ins['est_present'] !== 'OUI') {
        return 'La participation effective doit d’abord être validée dans l’onglet Suivi.';
    }
    if (($ins['date_attribution'] ?? '') !== '' && $ins['date_attribution'] !== null) {
        return nom_participant($ins) . ' : rétribution déjà attribuée.';
    }
    $coupon = $type === 'bon_achat' ? 'COUPON-' . strtoupper(bin2hex(random_bytes(4))) : null;
    db()->prepare('UPDATE retribution SET montant_verse = ?, code_coupon = ?, date_attribution = ? WHERE id_retribution = ?')
        ->execute([(string) ($exp['montant_retribution_prevu'] ?? '0'), $coupon, date('Y-m-d'), $ins['id_retribution']]);
    return null;
}

/** Déclenche l'envoi d'une rétribution attribuée (le participant est notifié). */
function envoyer_retribution(string $id, array $exp): ?string
{
    $ins = inscription_par_id($id, (string) $exp['id_exp']);
    if ($ins === null || ($ins['date_attribution'] ?? '') === '' || $ins['date_attribution'] === null) {
        return 'La rétribution doit d’abord être attribuée.';
    }
    if (($ins['date_envoi'] ?? '') !== '' && $ins['date_envoi'] !== null) {
        return nom_participant($ins) . ' : rétribution déjà envoyée.';
    }
    db()->prepare('UPDATE retribution SET date_envoi = ? WHERE id_retribution = ?')->execute([date('Y-m-d'), $ins['id_retribution']]);

    $texte = 'Votre rétribution pour « ' . $exp['titre_exp'] . ' » est envoyée (' . (EXP_TYPES_RETRIBUTION[$exp['type_retribution']] ?? $exp['type_retribution']);
    if ((string) $ins['montant_verse'] !== '' && (string) $ins['montant_verse'] !== '0') {
        $texte .= ', ' . $ins['montant_verse'];
    }
    $texte .= ').';
    if (($ins['code_coupon'] ?? '') !== '' && $ins['code_coupon'] !== null) {
        $texte .= ' Code du bon d’achat : ' . $ins['code_coupon'] . '.';
    }
    envoyer_message((string) $exp['id_exp'], USER_ID_COURANT, 'Rétribution envoyée', $texte, [$ins['id_utilisateur']]);
    return null;
}
