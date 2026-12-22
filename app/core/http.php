<?php
declare(strict_types=1);

// Requête / réponse HTTP : redirections, JSON, messages flash, lecture des champs POST, adresses.

//Répond en JSON et arrête le script.
function repondre_json(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Redirige vers une page puis arrête le script. */
function rediriger(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Enregistre un message affiché sur la prochaine page ($type : 'ok' ou 'erreur'). */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Valeur texte d'un champ de formulaire (nettoyée des espaces), '' si absente. */
function post_texte(string $cle): string
{
    return isset($_POST[$cle]) && is_string($_POST[$cle]) ? trim($_POST[$cle]) : '';
}

/** Identifiant (EXP01, C03…) reçu en POST ; '' s'il a un format invalide. */
function post_id(string $cle): string
{
    $v = post_texte($cle);
    return preg_match('/^[A-Za-z0-9_-]{1,50}$/', $v) ? $v : '';
}

/** Adresse d'une page liée à une expérimentation (ex. : planning.php?id=EXP02). */
function lien_projet(string $page, string $idExp): string
{
    return $page . '?id=' . rawurlencode($idExp);
}

/** Adresse de la page courante avec le thème demandé (garde les autres paramètres, dont id). */
function url_theme(string $theme): string
{
    return '?' . http_build_query(['theme' => $theme] + $_GET);
}
