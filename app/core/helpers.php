<?php
declare(strict_types=1);

// Fonctions utilitaires sans lien avec la base : échappement HTML, formats de dates / durées, validation.

/** Échappe une valeur pour l’affichage HTML. */
function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Raccourcit un texte à $max caractères (en gardant l'extension s'il s'agit d'un nom de fichier). */
function tronquer(string $texte, int $max = DOCUMENT_MAX, string $ext = ''): string
{
    $suffixe = $ext !== '' ? '.' . $ext : '';
    if (mb_strlen($texte) <= $max) {
        return $texte;
    }
    return mb_substr($texte, 0, $max - mb_strlen($suffixe)) . $suffixe;
}

/** Date SQL (Y-m-d) → jj/mm/aaaa ; chaîne vide si absente. */
function date_fr(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', substr($date, 0, 10));
    return $d ? $d->format('d/m/Y') : $date;
}

/** Date SQL → « lun. 12/01/2027 ». */
function jour_fr(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', substr($date, 0, 10));
    if (!$d) {
        return $date;
    }
    $jours = ['lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.'];
    return $jours[(int) $d->format('N') - 1] . ' ' . $d->format('d/m/Y');
}

/** Heure SQL (09:00:00) → 09:00. */
function heure_fr(?string $heure): string
{
    return $heure === null || $heure === '' ? '' : substr($heure, 0, 5);
}

/** Durée d'une session en minutes (colonne TIME, ex. 00:45:00) → nombre de minutes, null si vide. */
function duree_en_minutes(?string $time): ?int
{
    if ($time === null || !preg_match('/^(\d+):(\d{2})/', $time, $m)) {
        return null;
    }
    return (int) $m[1] * 60 + (int) $m[2];
}

/** 45 → 00:45:00 (format TIME). */
function minutes_en_time(int $minutes): string
{
    return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
}

/** Durée d'une session, lisible : « 45 min » ou « 1 h 30 ». */
function duree_minutes(?string $time): string
{
    $m = duree_en_minutes($time);
    if ($m === null) {
        return '';
    }
    return $m >= 60 && $m % 60 === 0 ? intdiv($m, 60) . ' h'
        : ($m > 60 ? intdiv($m, 60) . ' h ' . str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) : $m . ' min');
}

/** Date AAAA-MM-JJ valide ou null. */
function date_valide(string $v): ?string
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return null;
    }
    return $v;
}

/** Heure HH:MM (ou HH:MM:SS) → HH:MM:00, ou null. */
function heure_valide(string $v): ?string
{
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $v, $m)) {
        return null;
    }
    return $m[1] . ':' . $m[2] . ':00';
}
