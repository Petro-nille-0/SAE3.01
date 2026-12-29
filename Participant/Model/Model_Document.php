<?php
require_once __DIR__ . '/Model_BDD.php';

function getDocumentsPublics(PDO $conn, string $idExp): array {
    $stmt = $conn->prepare(
        "SELECT id_document, titre_document, type_document, nom_fichier, date_ajout_document
         FROM document
         WHERE id_exp = ? AND est_public = 'OUI'
         ORDER BY date_ajout_document, titre_document"
    );
    $stmt->execute([$idExp]);
    return $stmt->fetchAll();
}

function getDocumentPublic(PDO $conn, string $idDocument): ?array {
    $stmt = $conn->prepare("SELECT * FROM document WHERE id_document = ? AND est_public = 'OUI'");
    $stmt->execute([$idDocument]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}