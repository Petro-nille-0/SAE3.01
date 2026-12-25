<?php
require_once __DIR__ . '/../Model/Model_Utilisateur.php';

$erreur = '';
$identifiant = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim($_POST['identifiant'] ?? '');
    $motDePasse  = $_POST['mot_de_passe'] ?? '';
    $conn = connect();

    if ($identifiant === '' || $motDePasse === '') {
        $erreur = 'Veuillez renseigner votre identifiant et votre mot de passe.';
    } elseif (checkUserPassword($conn, $identifiant, $motDePasse)) {
        session_regenerate_id(true);
        $_SESSION['email']  = $identifiant;
        $_SESSION['id'] = getIdUtilisateur($conn, $identifiant);
        $_SESSION['prenom'] = checkName($conn, $identifiant);
        header('Location: index.php?page=accueil');
        exit;
    } else {
        $erreur = 'Identifiant ou mot de passe incorrect.';
        
    }
}

require __DIR__ . '/../View/View_connexion.php';