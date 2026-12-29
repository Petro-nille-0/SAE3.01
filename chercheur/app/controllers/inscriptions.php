<?php
declare(strict_types=1);

$projet = exiger_projet();
$idExp  = $projet['id'];
$exp    = $projet['donnees'];

$filtre = isset($_GET['statut']) && is_string($_GET['statut']) ? $_GET['statut'] : '';
$urlPage = lien_projet('inscriptions.php', $idExp) . ($filtre !== '' ? '&statut=' . rawurlencode($filtre) : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_texte('action');
    try {
        if ($action === 'statut_inscription') {
            $nouveau = post_texte('statut');
            $message = changer_statut_inscription(post_id('id_inscription'), $idExp, $nouveau);
            $message !== null
                ? flash('erreur', $message)
                : flash('ok', 'Inscription ' . mb_strtolower(INSCRIPTION_STATUTS[$nouveau]) . '.');
        } elseif ($action === 'valider_tout') {
            $ok = 0;
            $echecs = [];
            foreach (inscriptions_charges($idExp) as $i) {
                if ($i['statut_inscription'] !== 'en_attente') {
                    continue;
                }
                $message = changer_statut_inscription((string) $i['id_inscription'], $idExp, 'validee');
                $message === null ? $ok++ : $echecs[] = $message;
            }
            flash('ok', $ok . ' inscription(s) validée(s).');
            foreach ($echecs as $message) {
                flash('erreur', $message);
            }
        }
    } catch (Throwable $ex) {
        flash('erreur', DEBUG ? 'Base de données : ' . $ex->getMessage() : 'L’action a échoué.');
    }
    rediriger($urlPage);
}

$toutes = inscriptions_charges($idExp);
$compte = array_fill_keys(array_keys(INSCRIPTION_STATUTS), 0);
foreach ($toutes as $i) {
    $compte[$i['statut_inscription']] = ($compte[$i['statut_inscription']] ?? 0) + 1;
}
if (!isset(INSCRIPTION_STATUTS[$filtre]) && $filtre !== 'toutes') {
    $filtre = $compte['en_attente'] > 0 ? 'en_attente' : 'toutes';
}
$affichees = $filtre === 'toutes' ? $toutes : array_values(array_filter($toutes, static fn(array $i): bool => $i['statut_inscription'] === $filtre));

require VIEWS_DIR . '/pages/inscriptions.php';
