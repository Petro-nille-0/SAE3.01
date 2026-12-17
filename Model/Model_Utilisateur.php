<?php
require_once __DIR__ . '/Model_BDD.php';

function checkUser(PDO $conn, string $identifiant, string $mdp): bool {
    $stmt = $conn->prepare('SELECT mot_de_passe_hash FROM utilisateur WHERE email_utilisateur = ?');
    $stmt->execute([$identifiant]);
    $hash = $stmt->fetchColumn(); // false si l'utilisateur n'existe pas

    return $hash !== false && password_verify($mdp, $hash);
}

function checkName(PDO $conn, string $identifiant): string {
    $stmt = $conn->prepare('SELECT prenom_utilisateur FROM utilisateur WHERE email_utilisateur = ?');
    $stmt->execute([$identifiant]);
    return (string) $stmt->fetchColumn();
}