<?php
declare(strict_types=1);

$projet = exiger_projet();
$idExp  = $projet['id'];
$exp    = $projet['donnees'];
$urlPage = lien_projet('retributions.php', $idExp);
$type = (string) ($exp['type_retribution'] ?? 'aucune');
$retribue = $type !== '' && $type !== 'aucune';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_texte('action');
    try {
        if (in_array($action, ['attribuer', 'envoyer'], true)) {
            $message = $action === 'attribuer' ? attribuer_retribution(post_id('id_inscription'), $exp) : envoyer_retribution(post_id('id_inscription'), $exp);
            $message !== null ? flash('erreur', $message) : flash('ok', $action === 'attribuer' ? 'Rétribution attribuée.' : 'Rétribution envoyée ; le participant est prévenu.');
        } elseif (in_array($action, ['attribuer_tout', 'envoyer_tout'], true)) {
            $ok = 0;
            foreach (inscriptions_charges($idExp) as $i) {
                if ($i['statut_inscription'] !== 'validee') {
                    continue;
                }
                $attribuee = ($i['date_attribution'] ?? '') !== '' && $i['date_attribution'] !== null;
                $envoyee = ($i['date_envoi'] ?? '') !== '' && $i['date_envoi'] !== null;
                if ($action === 'attribuer_tout' && !$attribuee && $i['est_present'] === 'OUI') {
                    attribuer_retribution((string) $i['id_inscription'], $exp) === null && $ok++;
                } elseif ($action === 'envoyer_tout' && $attribuee && !$envoyee) {
                    envoyer_retribution((string) $i['id_inscription'], $exp) === null && $ok++;
                }
            }
            flash('ok', $ok . ($action === 'attribuer_tout' ? ' rétribution(s) attribuée(s).' : ' rétribution(s) envoyée(s).'));
        }
    } catch (Throwable $ex) {
        flash('erreur', DEBUG ? 'Base de données : ' . $ex->getMessage() : 'L’action a échoué.');
    }
    rediriger($urlPage);
}

$validees = array_values(array_filter(inscriptions_charges($idExp), static fn(array $i): bool => $i['statut_inscription'] === 'validee'));
$aAttribuer = $aEnvoyer = $envoyees = 0;
$lignes = [];
foreach ($validees as $i) {
    $attribuee = ($i['date_attribution'] ?? '') !== '' && $i['date_attribution'] !== null;
    $envoyee = ($i['date_envoi'] ?? '') !== '' && $i['date_envoi'] !== null;
    $i['etat'] = $envoyee ? 'envoyee' : ($attribuee ? 'attribuee' : ($i['est_present'] === 'OUI' ? 'a_attribuer' : 'non_eligible'));
    match ($i['etat']) {
        'a_attribuer' => $aAttribuer++,
        'attribuee' => $aEnvoyer++,
        'envoyee' => $envoyees++,
        default => null,
    };
    $lignes[] = $i;
}

require VIEWS_DIR . '/pages/retributions.php';
