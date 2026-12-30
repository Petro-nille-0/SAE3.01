<?php

//  on renvoie directement vers l'espace si l'utilisateur est déjà connecté
$roleSession = (string) ($_SESSION['role'] ?? '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset(ESPACES[$roleSession])) {
    header('Location: ' . ESPACES[$roleSession]);
    exit;
}

$erreur = '';
$identifiant = '';
$succes = isset($_GET['inscrit']) ? 'Compte créé : vous pouvez vous connecter.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../Admin/app/core/bootstrap.php';

    $identifiant = trim((string) ($_POST['identifiant'] ?? ''));
    $motDePasse  = (string) ($_POST['mot_de_passe'] ?? '');

    if ($identifiant === '' || $motDePasse === '') {
        $erreur = 'Veuillez renseigner votre identifiant et votre mot de passe.';
    } elseif (Journal::echecsConnexionRecents(Journal::adresseIp(), 15) >= 5) {
        $erreur = 'Trop de tentatives. Réessayez dans quelques minutes.';
        Journal::ecrire('connexion', 'Connexion bloquée (trop de tentatives)', false, null);
    } else {
        // Courriel ou identifiant (U05)
        $u = Utilisateur::trouverPourConnexion($identifiant);
        $hash = $u ? (string) $u['mot_de_passe_hash'] : password_hash('x', PASSWORD_DEFAULT);
        $ok = password_verify($motDePasse, $hash) && $u && est_actif((string) $u['compte_actif']);

        if (!$ok) {
            $erreur = 'Identifiant ou mot de passe incorrect.';
            Journal::ecrire('connexion', 'Tentative de connexion échouée', false, $u ? (string) $u['id_utilisateur'] : null);
        } else {
            $role = strtolower(trim((string) $u['role_utilisateur']));
            if (!isset(ESPACES[$role])) {
                $erreur = 'Votre espace n’est pas encore disponible sur cette application.';
                Journal::ecrire('connexion', 'Connexion refusée (espace indisponible pour le rôle « ' . $role . ' »)', false, (string) $u['id_utilisateur']);
            } else {
                Auth::ouvrirSession($u);
                $_SESSION['id'] = (string) $u['id_utilisateur']; 
                header('Location: ' . ESPACES[$role]);
                exit;
            }
        }
    }
}

require __DIR__ . '/View_connexion.php';
