<?php
declare(strict_types=1);

// Composants d'affichage réutilisables : badges, messages flash, champs de formulaire, boutons, barres.

function libelle_statut(?string $statut): string
{
    return EXP_STATUTS[$statut ?? ''] ?? (($statut ?? '') !== '' ? $statut : '—');
}

/** Étiquette HTML (variantes : ok, attente, ko, info). */
function badge(string $texte, string $variante = ''): string
{
    return '<span class="badge' . ($variante !== '' ? ' badge-' . $variante : '') . '">' . e($texte) . '</span>';
}

function badge_inscription(?string $statut): string
{
    $variantes = ['validee' => 'ok', 'en_attente' => 'attente', 'refusee' => 'ko', 'annulee' => 'ko'];
    return badge(INSCRIPTION_STATUTS[$statut ?? ''] ?? (string) $statut, $variantes[$statut ?? ''] ?? '');
}

/** Affiche (une seule fois) les messages enregistrés par flash(). */
function flash_afficher(): void
{
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $erreur = $f['type'] === 'erreur';
        echo '<div class="div-6 flash" role="', $erreur ? 'alert' : 'status', '"><div class="texte"><div class="text-wrapper-7 ',
             $erreur ? 'message-erreur' : 'message-ok', '">', e($f['message']), '</div></div></div>';
    }
    unset($_SESSION['flash']);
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
