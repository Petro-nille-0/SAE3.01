<?php
declare(strict_types=1);

// =====================================================================
// Mise en page commune : barre latérale, en-tête de page, onglets d'une
// expérimentation, champs de formulaire et boutons d'action.
// =====================================================================

/** Affiche la barre latérale (logo + menu), commune à toutes les pages. */
function barre_laterale(array $img): void
{
    // « Tableau de bord » : l'expérimentation courante, sinon la dernière consultée, sinon la liste
    $id = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : ($_SESSION['derniere_exp'] ?? null);
    $urlTableau = is_string($id) && $id !== '' ? lien_projet('projets_membre.php', $id) : 'experimentations.php';

    // Entrée du menu à mettre en évidence selon la page affichée
    $page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $actif = match ($page) {
        'projets_membre.php' => 'tableau',
        'profil.php'         => 'profil',
        'notifications.php'  => 'notifications',
        default              => 'projets', // liste et pages d'une expérimentation
    };
    $nbNotifs = compter_notifications();

    $menu = [
        'tableau'       => ['Tableau de bord', $img['dashboard'],     $urlTableau],
        'projets'       => ['Projets',         $img['projets'],       'experimentations.php'],
        'profil'        => ['Mon profil',      $img['profil'],        'profil.php'],
        'notifications' => ['Notifications',   $img['notifications'], 'notifications.php'],
    ];
    ?>
    <aside class="barre-laterale">
        <div class="marque">
            <img class="marque-logo" src="<?= e($img['logo']) ?>" alt="Logo">
            <div class="marque-nom">UMLAB</div>
        </div>
        <nav class="menu-nav" aria-label="Navigation principale">
            <?php foreach ($menu as $cle => [$libelle, $icone, $url]): ?>
            <a class="menu-item<?= $cle === $actif ? ' menu-actif' : '' ?>" href="<?= e($url) ?>"<?= $cle === $actif ? ' aria-current="page"' : '' ?>>
                <img class="menu-icone" src="<?= e($icone) ?>" alt="">
                <span class="menu-libelle"><?= e($libelle) ?><?php if ($cle === 'notifications' && $nbNotifs > 0): ?> <span class="pastille" title="Actions en attente"><?= $nbNotifs ?></span><?php endif; ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <?php
}

/** Onglets de navigation d'une expérimentation ($actif : tableau, infos, planning, inscriptions, suivi, retributions, communication, stats). */
function onglets_experimentation(string $actif): void
{
    global $projet;
    $id = $projet['id'];
    try {
        $attente = compter_inscriptions_en_attente($id);
    } catch (Throwable $t) {
        $attente = 0;
    }
    $onglets = [
        'tableau'       => ['Tableau de bord', 'projets_membre.php'],
        'infos'         => ['Paramètres', 'experimentation_membre.php'],
        'planning'      => ['Planning', 'planning.php'],
        'inscriptions'  => ['Inscriptions', 'inscriptions.php'],
        'suivi'         => ['Suivi', 'suivi.php'],
        'retributions'  => ['Rétributions', 'retributions.php'],
        'communication' => ['Communication', 'communication.php'],
        'stats'         => ['Statistiques', 'statistiques.php'],
    ];
    echo '<nav class="onglets" aria-label="Sections de l’expérimentation">';
    foreach ($onglets as $cle => [$libelle, $page]) {
        $courant = $cle === $actif;
        echo '<a class="onglet', $courant ? ' onglet-actif' : '', '" href="', e(lien_projet($page, $id)), '"',
             $courant ? ' aria-current="page"' : '', '>', e($libelle);
        if ($cle === 'inscriptions' && $attente > 0) {
            echo ' <span class="pastille" title="Inscriptions en attente">', $attente, '</span>';
        }
        echo '</a>';
    }
    echo '</nav>';
}

/** Ligne « Équipe · Laboratoire · Modèle · Créée le… » d'une expérimentation. */
function infos_experimentation(array $exp): string
{
    $parts = [];
    if (($exp['nom_equipe'] ?? '') !== '') {
        $parts[] = 'Équipe : ' . $exp['nom_equipe'];
    }
    if (($exp['nom_labo'] ?? '') !== '') {
        $parts[] = 'Laboratoire : ' . $exp['nom_labo'];
    }
    if (($exp['nom_modele'] ?? '') !== '') {
        $parts[] = 'Modèle : ' . $exp['nom_modele'];
    }
    if (($exp['date_creation_exp'] ?? '') !== '') {
        $parts[] = 'Créée le ' . date_fr($exp['date_creation_exp']);
    }
    return implode(' · ', $parts);
}

/**
 * Début de page : <head>, barre latérale, fil d'Ariane et, pour une expérimentation, titre + onglets.
 * $section : nom de la page (fil d'Ariane) ; $onglet : onglet actif (null hors expérimentation).
 */
function page_debut(string $titre, string $section = '', ?string $onglet = null): void
{
    global $theme, $themeAutre, $img, $projet;
    $css = ['globals.css', 'styleguide.css', 'style_experimentation.css', 'style-gestion.css', 'navigation.css'];
    ?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title><?= e($titre) ?></title>
    <?php foreach ($css as $f): ?>
    <link rel="stylesheet" href="<?= e($f) ?>?v=<?= (int) @filemtime(__DIR__ . '/' . $f) ?>">
    <?php endforeach; ?>
</head>

<body data-collection-1-mode="<?= e($theme) ?>">
    <div class="page-exprimentation page-gestion">
        <?php barre_laterale($img); ?>
        <a class="bascule-theme" href="<?= e(url_theme($themeAutre)) ?>" title="Changer de thème"><img class="clair-sombre" src="<?= e($img['theme']) ?>" alt="mode clair/sombre"/></a>
        <div class="arborescence"><a class="nav-lien" href="experimentations.php">Expérimentations</a><?php
            if ($projet !== null) {
                echo '  ›  <a class="nav-lien" href="', e(lien_projet('experimentation_membre.php', $projet['id'])), '">', e($projet['titre']), '</a>';
            }
            if ($section !== '') {
                echo '  ›  ', e($section);
            }
        ?></div>

        <div class="contenu">
            <?php if ($onglet !== null && $projet !== null): $exp = $projet['donnees']; ?>
            <div class="en-tete">
                <div class="titre-et-statut">
                    <div class="titre"><?= e($projet['titre']) ?></div>
                    <div class="div-wrapper"><div class="text-wrapper"><?= e(libelle_statut($exp['statut_exp'] ?? null)) ?></div></div>
                </div>
                <p class="informations"><?= e(infos_experimentation($exp)) ?></p>
            </div>
            <?php onglets_experimentation($onglet); ?>
            <?php endif; ?>
            <?php flash_afficher(); ?>
<?php
}

/** Fin de page (ferme le contenu) ; $script : JavaScript propre à la page. */
function page_fin(string $script = ''): void
{
    ?>
        </div>
    </div>
    <script>
        // Confirmation avant une action irréversible : <form data-confirm="message">
        document.addEventListener('submit', function (ev) {
            var msg = ev.target.getAttribute('data-confirm');
            if (msg && !window.confirm(msg)) { ev.preventDefault(); }
        });
    <?= $script ?>
    </script>
</body>

</html>
<?php
}

/**
 * Champ de formulaire (input, select ou textarea) dans la boîte .valeur.
 * Options : type, requis, max (longueur), min, maxval, step, options (select : valeur => libellé),
 * multiligne, aide, id, placeholder.
 */
function champ_formulaire(string $nom, string $label, string $valeur, array $opts = []): void
{
    $type = $opts['type'] ?? 'text';
    $id = $opts['id'] ?? 'champ-' . $nom;
    $requis = !empty($opts['requis']);

    echo '<div class="div-5"><label class="text-wrapper-5" for="', e($id), '">', e($label), $requis ? ' *' : '', '</label><div class="valeur">';

    if (isset($opts['options'])) {
        echo '<select class="text-wrapper-6" id="', e($id), '" name="', e($nom), '"', $requis ? ' required' : '', '>';
        foreach ($opts['options'] as $val => $lib) {
            echo '<option value="', e((string) $val), '"', (string) $val === $valeur ? ' selected' : '', '>', e((string) $lib), '</option>';
        }
        echo '</select>';
    } elseif (!empty($opts['multiligne'])) {
        echo '<textarea class="text-wrapper-6" id="', e($id), '" name="', e($nom), '" rows="', (int) ($opts['lignes'] ?? 4), '"',
             isset($opts['max']) ? ' maxlength="' . (int) $opts['max'] . '"' : '', $requis ? ' required' : '', '>', e($valeur), '</textarea>';
    } else {
        echo '<input class="text-wrapper-6" type="', e($type), '" id="', e($id), '" name="', e($nom), '" value="', e($valeur), '"',
             isset($opts['max']) ? ' maxlength="' . (int) $opts['max'] . '"' : '',
             isset($opts['min']) ? ' min="' . e((string) $opts['min']) . '"' : '',
             isset($opts['maxval']) ? ' max="' . e((string) $opts['maxval']) . '"' : '',
             isset($opts['step']) ? ' step="' . e((string) $opts['step']) . '"' : '',
             isset($opts['placeholder']) ? ' placeholder="' . e((string) $opts['placeholder']) . '"' : '',
             $requis ? ' required' : '', '>';
    }
    echo '</div>';
    if (!empty($opts['aide'])) {
        echo '<div class="aide">', e($opts['aide']), '</div>';
    }
    echo '</div>';
}

/**
 * Petit formulaire POST contenant un seul bouton (valider, refuser, supprimer…).
 * $champs : champs cachés (action, id…). $confirmation : message demandé avant l'envoi.
 */
function bouton_action(string $libelle, array $champs, string $classe = 'div-wrapper-2', ?string $confirmation = null, string $action = ''): void
{
    echo '<form class="en-ligne" method="post" action="', e($action), '"', $confirmation !== null ? ' data-confirm="' . e($confirmation) . '"' : '', '>';
    foreach ($champs as $nom => $valeur) {
        echo '<input type="hidden" name="', e((string) $nom), '" value="', e((string) $valeur), '">';
    }
    echo '<button type="submit" class="', e($classe), ' bouton-submit petit"><span class="text-wrapper-2">', e($libelle), '</span></button></form>';
}

/** Lien-bouton (navigation). */
function bouton_lien(string $libelle, string $url, string $classe = 'div-wrapper-2'): void
{
    echo '<a class="', e($classe), ' petit" href="', e($url), '"><span class="text-wrapper-2">', e($libelle), '</span></a>';
}

/** Barre de pourcentage (0 à 100) pour les statistiques. */
function barre(int|float $pourcentage): string
{
    $p = max(0, min(100, (int) round($pourcentage)));
    return '<div class="barre-de-progression"><div class="progression" style="width: ' . $p . '%"></div></div>';
}
