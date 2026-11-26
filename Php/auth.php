<?php
declare(strict_types=1);
require_once __DIR__ . '/constantes.php';

const URL_CONNEXION = '/SAE3.01-1/Php/dev-session.php';  

if (session_status() === PHP_SESSION_NONE) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
}

/** Échappement HTML (nommé h() pour ne pas entrer en conflit avec e() de Header.php). */
function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/**
 * Réserve la page aux administrateurs.
 */
function exiger_admin(): void
{
    $ok = !empty($_SESSION['id_utilisateur'])
        && strtolower((string) ($_SESSION['role'] ?? '')) === strtolower(ROLE_ADMIN);
    if (!$ok) {
        header('Location: ' . URL_CONNEXION);
        exit;
    }
}

// ---- Protection CSRF (formulaires POST) ----
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_champ(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_verifier(): void
{
    if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Requête invalide.');
    }
}

// ---- Messages affichés une seule fois ----
function flash(string $type, string $texte): void
{
    $_SESSION['flash'] = ['type' => $type, 'texte' => $texte];
}

function flash_afficher(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $classe = $f['type'] === 'ok' ? 'ok' : 'erreur';
    return '<div class="message ' . $classe . '" role="status">' . h($f['texte']) . '</div>';
}
