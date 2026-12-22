<?php
declare(strict_types=1);

$projet = exiger_projet();
$idExp  = $projet['id'];
$exp    = $projet['donnees'];
$urlPage = lien_projet('communication.php', $idExp);

$saisie = ['audience' => 'tous', 'objet' => '', 'contenu' => ''];
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_texte('action') === 'envoyer_message') {
    foreach ($saisie as $cle => $_) {
        $saisie[$cle] = post_texte($cle);
    }
    if (!isset(AUDIENCES[$saisie['audience']])) {
        $erreurs[] = 'Destinataires invalides.';
    }
    if ($saisie['objet'] === '') {
        $erreurs[] = 'L’objet est obligatoire.';
    } elseif (mb_strlen($saisie['objet']) > OBJET_MAX) {
        $erreurs[] = 'L’objet ne doit pas dépasser ' . OBJET_MAX . ' caractères.';
    }
    if ($saisie['contenu'] === '') {
        $erreurs[] = 'Le message est vide.';
    } elseif (mb_strlen($saisie['contenu']) > 5000) {
        $erreurs[] = 'Le message ne doit pas dépasser 5000 caractères.';
    }

    if (!$erreurs) {
        try {
            $destinataires = participants_experimentation($idExp, $saisie['audience']);
            if (!$destinataires) {
                $erreurs[] = 'Aucun participant ne correspond à ce choix.';
            } else {
                $n = envoyer_message($idExp, USER_ID_COURANT, $saisie['objet'], $saisie['contenu'], array_column($destinataires, 'id_utilisateur'));
                flash('ok', 'Message envoyé à ' . $n . ' participant' . ($n > 1 ? 's' : '') . '.');
                rediriger($urlPage);
            }
        } catch (Throwable $ex) {
            $erreurs[] = DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible d’envoyer le message.';
        }
    }
}

$effectifs = [];
foreach (array_keys(AUDIENCES) as $a) {
    $effectifs[$a] = count(participants_experimentation($idExp, $a));
}
$messages = messages_charges($idExp);

require VIEWS_DIR . '/pages/communication.php';
