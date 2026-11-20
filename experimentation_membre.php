<?php
declare(strict_types=1);

function e(?string $v): string{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$img = [
    'theme' => 'ACHANGER',
    'logo' => 'ACHANGER',
    'dashboard' => 'ACHANGER',
    'profil' => 'ACHANGER',
    'notifications' => 'ACHANGER',
];

//Thème : "mode-clair" ou "mode-sombre"
$theme = $_COOKIE['theme'] ?? 'mode-clair';
if (!in_array($theme, ['mode-clair', 'mode-sombre'], true)) {
    $theme = 'mode-clair';
}

$exp = [
    'titre' => 'Expérience 1',
    'statut' => 'En cours',
    'role' => 'Membre de l’équipe',
    'porteur' => '[User]',
    'laboratoire' => '[Laboratoire]',
    'cree_le' => 'xx/xx/xxxx',
    'modifie_le' => 'xx/xx/xxxx',
];

$parametres = [
    'pleine' => [
        'Titre' => 'Expérience 1',
        'Description' => '[Description de l’expérimentation]',
    ],
    'lignes' => [
        ['Date de début' => '12/01/2027', 'Date de fin' => '26/02/2027'],
        ['Durée d’une session' => '45 min', 'Nombre de sessions' => '2'],
        ['Rétribution' => 'Oui', 'Type de rétribution' => 'Bon d’achat'],
        ['Inscription' => 'Avec validation du responsable', 'Participants maximum' => '24'],
    ],
];

$restrictions = [
    ['Âge' => '18 – 35 ans', 'Genre' => 'Tous'],
    ['Langue' => 'Français', 'Port de lunettes' => 'Non requis'],
    ['Consentement' => 'Obligatoire avant inscription', 'Autres critères' => '[Aucun]'],
];

$ressources = [
    ['nom' => 'Protocole_experimental.pdf', 'desc' => 'Protocole expérimental · ajouté le xx/xx/xxxx', 'url' => '#'],
    ['nom' => 'Questionnaire_1', 'desc' => 'Questionnaire · lien externe (LimeSurvey)', 'url' => '#'],
    ['nom' => 'Fiche_de_consentement.pdf', 'desc' => 'Fiche de consentement · ajoutée le xx/xx/xxxx', 'url' => '#'],
];

$stats = [
    'inscrits' => 18,
    'places' => 24,
    'taux' => 75,
    'incidents' => 1,
    'sessions_faites' => 12,
    'sessions_total' => 24,
];

$pctSessions = $stats['sessions_total'] > 0 ? (int) round($stats['sessions_faites'] / $stats['sessions_total'] * 100) : 0;

$creneaux = [
    ['date' => 'lun. 12/01/2027 · 10h00 – 10h45', 'detail' => 'Salle [B12] · 4 / 6 places · Statut : confirmé'],
    ['date' => 'mar. 13/01/2027 · 14h00 – 14h45', 'detail' => 'Salle [B12] · 2 / 6 places · Statut : confirmé'],
    ['date' => 'mer. 14/01/2027 · 09h00 – 09h45', 'detail' => 'Aucune salle · 0 / 6 places · Statut : à valider par le gestionnaire'],
];

$retributions = ['attribuees' => 12, 'en_attente' => 5, 'type' => 'bon d’achat'];

$menu = [
    ['label' => 'Tableau de bord', 'img' => $img['dashboard'],     'url' => '#', 'classe' => 'texte-2', 'groupe' => 'group-3'],
    ['label' => 'Mon profil',      'img' => $img['profil'],        'url' => '#', 'classe' => 'texte-3', 'groupe' => 'group-3'],
    ['label' => 'Notifications',   'img' => $img['notifications'], 'url' => '#', 'classe' => 'texte-3', 'groupe' => 'group-5'],
];

//Affiche une ligne de deux champs (libellé => valeur).
function ligne_champs(array $champs): void
{
    echo '<div class="ligne-de-champs">';
    foreach ($champs as $label => $valeur) {
        echo '<div class="div-5">',
             '<div class="text-wrapper-5">', e($label), '</div>',
             '<div class="valeur"><div class="text-wrapper-6">', e($valeur), '</div></div>',
             '</div>';
    }
    echo '</div>';
}

//Affiche un bouton (classe : div-wrapper-2 = bleu, div-wrapper-3 = orange).
function bouton(string $texte, string $classe = 'div-wrapper-2', string $url = '#'): void
{
    echo '<a href="', e($url), '" class="', e($classe), '">',
         '<div class="text-wrapper-2">', e($texte), '</div></a>';
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title><?= e($exp['titre']) ?> – Expérimentations</title>
    <link rel="stylesheet" href="globals.css">
    <link rel="stylesheet" href="styleguide.css">
    <link rel="stylesheet" href="style.css">
</head>

<body data-collection-1-mode="<?= e($theme) ?>">
    <div class="page-exprimentation">
        <div class="rectangle"></div>
        <img class="clair-sombre" src="<?= e($img['theme']) ?>" alt="mode clair/sombre"/>
        <div class="arborescence">Expérimentations  ›  <?= e($exp['titre']) ?></div>

        <div class="contenu">
            <div class="en-tete">
                <div class="titre-et-statut">
                    <div class="titre"><?= e($exp['titre']) ?></div>
                    <div class="div-wrapper">
                        <div class="text-wrapper">Statut : <?= e($exp['statut']) ?></div>
                    </div>
                    <div class="div-wrapper">
                        <p class="text-wrapper">Rôle : <?= e($exp['role']) ?></p>
                    </div>
                </div>
                <p class="informations">Porteur de projet : <?= e($exp['porteur']) ?>   ·   Laboratoire :
                    <?= e($exp['laboratoire']) ?>   ·   Votre rôle : <?= e($exp['role']) ?>   ·  
                    Créée le <?= e($exp['cree_le']) ?>   ·   Modifiée le <?= e($exp['modifie_le']) ?></p>
                <div class="div">
                    <?php bouton('Contacter le porteur de projet'); ?>
                </div>
            </div>

            <div class="colonnes">
                <!-- Colonne gauche -->
                <div class="div-2">
                    <div class="div-3">
                        <div class="text-wrapper-3">Paramètres de l’expérimentation</div>
                        <p class="text-wrapper-4">Consultation uniquement · seul le porteur de projet peut modifier ces
                            informations.</p>
                        <?php foreach ($parametres['pleine'] as $label => $valeur): ?>
                        <div class="div-4">
                            <div class="text-wrapper-5"><?= e($label) ?></div>
                            <div class="valeur">
                                <div class="text-wrapper-6"><?= e($valeur) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php foreach ($parametres['lignes'] as $ligne) { ligne_champs($ligne); } ?>
                    </div>

                    <div class="div-3">
                        <div class="text-wrapper-3">Restrictions de participation</div>
                        <p class="text-wrapper-4">Consultation uniquement · seul le porteur de projet peut modifier ces
                            informations.</p>
                        <?php foreach ($restrictions as $ligne) { ligne_champs($ligne); } ?>
                    </div>

                    <div class="div-3">
                        <div class="text-wrapper-3">Ressources associées</div>
                        <?php foreach ($ressources as $r): ?>
                        <div class="div-6">
                            <div class="texte">
                                <div class="text-wrapper-7"><?= e($r['nom']) ?></div>
                                <p class="text-wrapper-4"><?= e($r['desc']) ?></p>
                            </div>
                            <div class="actions">
                                <?php bouton('Ouvrir', 'div-wrapper-2', $r['url']); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php bouton('Ajouter une ressource', 'div-wrapper-3'); ?>
                    </div>
                </div>

                <!-- Colonne droite -->
                <div class="div-2">
                    <div class="div-3">
                        <div class="text-wrapper-3">Suivi et statistiques</div>
                        <div class="indicateurs">
                            <div class="div-7">
                                <div class="text-wrapper-8"><?= (int) $stats['inscrits'] ?> / <?= (int) $stats['places'] ?></div>
                                <div class="text-wrapper-4">Inscrits</div>
                            </div>
                            <div class="div-7">
                                <div class="text-wrapper-8"><?= (int) $stats['taux'] ?> %</div>
                                <div class="text-wrapper-4">Taux de participation</div>
                            </div>
                            <div class="div-7">
                                <div class="text-wrapper-8"><?= (int) $stats['incidents'] ?></div>
                                <div class="text-wrapper-4"><?= $stats['incidents'] > 1 ? 'Incidents signalés' : 'Incident signalé' ?></div>
                            </div>
                        </div>
                        <p class="sessions-r-alis-es">Sessions réalisées : <?= (int) $stats['sessions_faites'] ?> / <?= (int) $stats['sessions_total'] ?> (<?= $pctSessions ?> %)</p>
                        <div class="barre-de-progression">
                            <div class="progression" style="width: <?= $pctSessions ?>%"></div>
                        </div>
                        <div class="div">
                            <?php bouton('Signaler un incident'); ?>
                            <?php bouton('Voir toutes les statistiques', 'div-wrapper-3'); ?>
                        </div>
                    </div>

                    <div class="div-3">
                        <div class="text-wrapper-3">Planning des créneaux</div>
                        <?php foreach ($creneaux as $c): ?>
                        <div class="div-6">
                            <div class="texte">
                                <p class="text-wrapper-7"><?= e($c['date']) ?></p>
                                <p class="text-wrapper-4"><?= e($c['detail']) ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <div class="div">
                            <?php bouton('Ouvrir le calendrier'); ?>
                        </div>
                    </div>

                    <div class="div-3">
                        <div class="text-wrapper-3">Communication et rétributions</div>
                        <div class="div-6">
                            <div class="texte">
                                <div class="text-wrapper-7">Messages aux participants</div>
                                <p class="text-wrapper-4">Messages envoyés par le porteur de projet</p>
                            </div>
                            <div class="actions">
                                <?php bouton('Consulter l’historique', 'div-wrapper-3'); ?>
                            </div>
                        </div>
                        <div class="div-6">
                            <div class="texte">
                                <p class="text-wrapper-7">Rétributions : <?= (int) $retributions['attribuees'] ?> attribuées · <?= (int) $retributions['en_attente'] ?> en attente</p>
                                <p class="text-wrapper-4">Suivi des attributions (<?= e($retributions['type']) ?>)</p>
                            </div>
                            <div class="actions">
                                <?php bouton('Voir le détail'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barre latérale -->
        <div class="group">
            <div class="text-wrapper-9">UMLAB</div>
            <img class="logoLeMans" src="<?= e($img['logo']) ?>" alt="Logo" />
        </div>
        <div class="group-2">
            <?php foreach ($menu as $item): ?>
            <div class="<?= e($item['groupe']) ?>">
                <?php if ($item['groupe'] === 'group-5'): ?>
                <div class="line-wrapper">
                    <div class="<?= e($item['classe']) ?>"><?= e($item['label']) ?></div>
                </div>
                <?php else: ?>
                <div class="group-4">
                    <div class="<?= e($item['classe']) ?>"><?= e($item['label']) ?></div>
                </div>
                <?php endif; ?>
                <img class="img" src="<?= e($item['img']) ?>" alt="" />
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>

</html>