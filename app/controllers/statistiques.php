<?php
declare(strict_types=1);

$projet = exiger_projet();
$idExp  = $projet['id'];
$exp    = $projet['donnees'];
$s = statistiques_experimentation($idExp);

/** Affiche une série de barres : libellé => effectif. */
function barres_repartition(array $serie, int $total): void
{
    foreach ($serie as $libelle => $n) {
        $pct = $total > 0 ? $n * 100 / $total : 0;
        echo '<div class="stat-ligne"><span>', e((string) $libelle), '</span>', barre($pct),
             '<span class="valeur-stat">', (int) $n, '</span></div>';
    }
}

require VIEWS_DIR . '/pages/statistiques.php';
