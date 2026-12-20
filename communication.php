<?php
declare(strict_types=1);

require_once __DIR__ . '/commun.php';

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

page_debut($projet['titre'] . ' – Communication', 'Communication', 'communication');
?>
            <div class="colonnes">
                <form class="div-2" method="post" action="<?= e($urlPage) ?>">
                    <div class="div-3">
                        <div class="text-wrapper-3">Nouveau message</div>
                        <div class="text-wrapper-4">Le message est enregistré comme notification pour chaque destinataire (ex. : changement de salle, rappel, consigne avant la session).</div>
                        <?php foreach ($erreurs as $erreur): ?>
                        <div class="text-wrapper-4 message-erreur" role="alert"><?= e($erreur) ?></div>
                        <?php endforeach; ?>
                        <input type="hidden" name="action" value="envoyer_message">
                        <?php
                        $optAudiences = [];
                        foreach (AUDIENCES as $cle => $libelle) {
                            $optAudiences[$cle] = $libelle . ' — ' . $effectifs[$cle];
                        }
                        champ_formulaire('audience', 'Destinataires', $saisie['audience'], ['options' => $optAudiences]);
                        champ_formulaire('objet', 'Objet', $saisie['objet'], ['requis' => true, 'max' => OBJET_MAX]);
                        champ_formulaire('contenu', 'Message', $saisie['contenu'], ['requis' => true, 'multiligne' => true, 'lignes' => 7, 'max' => 5000]);
                        ?>
                        <div class="div">
                            <button type="submit" class="div-wrapper-3 bouton-submit"><span class="text-wrapper-2">Envoyer aux participants</span></button>
                        </div>
                    </div>
                </form>

                <div class="div-2 colonne-large">
                    <div class="div-3">
                        <div class="text-wrapper-3">Messages envoyés (<?= count($messages) ?>)</div>
                        <?php if (!$messages): ?>
                        <div class="text-wrapper-4">Aucun message pour le moment.</div>
                        <?php endif; ?>
                        <?php foreach ($messages as $m): ?>
                        <div class="div-6">
                            <div class="texte">
                                <div class="text-wrapper-7"><?= e((string) $m['objet']) ?></div>
                                <div class="text-wrapper-4">
                                    <?= e(date_fr($m['date_envoi'])) ?> à <?= e(substr((string) $m['date_envoi'], 11, 5)) ?>
                                    · <?= (int) $m['nb_destinataires'] ?> destinataire<?= (int) $m['nb_destinataires'] > 1 ? 's' : '' ?>
                                    · par <?= e(trim(($m['prenom_utilisateur'] ?? '') . ' ' . ($m['nom_utilisateur'] ?? ''))) ?>
                                </div>
                            </div>
                            <details class="edition">
                                <summary class="div-wrapper-2 petit"><span class="text-wrapper-2">Lire le message</span></summary>
                                <div class="edition-corps"><p class="message-corps"><?= e((string) $m['contenu']) ?></p></div>
                            </details>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
<?php page_fin();
