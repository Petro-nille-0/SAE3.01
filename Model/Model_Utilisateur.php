<?php
require_once __DIR__ . '/Model_BDD.php';

function checkUserPassword(PDO $conn, string $identifiant, string $mdp): bool {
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

function emailExiste(PDO $conn, string $email): bool {
    $stmt = $conn->prepare('SELECT 1 FROM utilisateur WHERE email_utilisateur = ?');
    $stmt->execute([$email]);
    return $stmt->fetchColumn() !== false;
}

// Ici on crée l'ID de l'utilsateur afin de respecter le format de la base de Donnée en U01
function prochainIdUtilisateur(PDO $conn): string {
    $dernier = $conn->query(
        'SELECT id_utilisateur FROM utilisateur
         ORDER BY LENGTH(id_utilisateur) DESC, id_utilisateur DESC LIMIT 1'
    )->fetchColumn();

    if ($dernier !== false && preg_match('/^(\D*)(\d+)$/', (string) $dernier, $m)) {
        return $m[1] . str_pad((string) ((int) $m[2] + 1), strlen($m[2]), '0', STR_PAD_LEFT);
    }
    return 'U01';
}

function creerUtilisateur(PDO $conn, array $u): void {
    $stmt = $conn->prepare(
        'INSERT INTO utilisateur (id_utilisateur, nom_utilisateur, prenom_utilisateur, email_utilisateur,
            mot_de_passe_hash, role_utilisateur, date_creation_compte, compte_actif,
            date_naissance, genre, contraintes_specifiques, consentement_rgpd, date_consentement_rgpd)
         VALUES (?, ?, ?, ?, ?, ?, CURDATE(), ?, ?, ?, ?, ?, CURDATE())'
    );
    $stmt->execute([
        prochainIdUtilisateur($conn),
        $u['nom'], $u['prenom'], $u['email'],
        password_hash($u['mot_de_passe'], PASSWORD_DEFAULT),
        'participant',   
        'OUI',           // compte_actif
        $u['date_naissance'], $u['genre'], $u['contraintes'],
        'OUI',           // consentement_rgpd
    ]);
}

function getIdUtilisateur(PDO $conn, string $email): string {
    $stmt = $conn->prepare('SELECT id_utilisateur FROM utilisateur WHERE email_utilisateur = ?');
    $stmt->execute([$email]);
    return (string) $stmt->fetchColumn();
}

function getProfil(PDO $conn, string $id): ?array {
    $stmt = $conn->prepare(
        'SELECT nom_utilisateur, prenom_utilisateur, email_utilisateur, role_utilisateur,
                date_naissance, genre, contraintes_specifiques, email_contact
         FROM utilisateur WHERE id_utilisateur = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function modifierProfil(PDO $conn, string $id, array $p): void {
    $stmt = $conn->prepare(
        'UPDATE utilisateur
         SET nom_utilisateur = ?, prenom_utilisateur = ?, date_naissance = ?, genre = ?,
             contraintes_specifiques = ?, email_contact = ?
         WHERE id_utilisateur = ?'
    );
    $stmt->execute([
        $p['nom'], $p['prenom'], $p['date_naissance'], $p['genre'], $p['contraintes'],
        $p['email_contact'] === '' ? null : $p['email_contact'],
        $id,
    ]);
}

function modifierMotDePasse(PDO $conn, string $id, string $nouveau): void {
    $stmt = $conn->prepare('UPDATE utilisateur SET mot_de_passe_hash = ? WHERE id_utilisateur = ?');
    $stmt->execute([password_hash($nouveau, PASSWORD_DEFAULT), $id]);
}