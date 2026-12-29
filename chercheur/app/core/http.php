<?php
declare(strict_types=1);

function repondre_json(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function rediriger(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function post_texte(string $cle): string
{
    return isset($_POST[$cle]) && is_string($_POST[$cle]) ? trim($_POST[$cle]) : '';
}

function post_id(string $cle): string
{
    $v = post_texte($cle);
    return preg_match('/^[A-Za-z0-9_-]{1,50}$/', $v) ? $v : '';
}

function lien_projet(string $page, string $idExp): string
{
    return $page . '?id=' . rawurlencode($idExp);
}

function url_theme(string $theme): string
{
    return '?' . http_build_query(['theme' => $theme] + $_GET);
}
