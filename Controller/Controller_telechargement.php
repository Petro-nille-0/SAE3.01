<?php
require_once __DIR__ . '/../Model/Model_Document.php';

$doc = getDocumentPublic(connect(), $_GET['id'] ?? '');
if ($doc === null) {
    http_response_code(404);
    exit('Document introuvable.');
}

// Les fichiers sont dans SAE_app/docs. Le chemin en base ("/docs/exp01/notice_exp01.pdf") y est relatif.
$racine  = realpath(__DIR__ . '/../docs');
$fichier = $racine === false ? false
         : realpath(__DIR__ . '/..' . '/' . ltrim((string) $doc['chemin_fichier'], '/'));

// Le fichier doit exister ET se trouver dans docs/ (protège contre les "../")
if ($fichier === false || strpos($fichier, $racine . DIRECTORY_SEPARATOR) !== 0 || !is_file($fichier)) {
    http_response_code(404);
    exit('Fichier introuvable sur le serveur.');
}

$types = [
    'pdf'  => 'application/pdf',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls'  => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'txt'  => 'text/plain; charset=utf-8',
];
$ext = strtolower(pathinfo($fichier, PATHINFO_EXTENSION));
$nom = preg_replace('/[^A-Za-z0-9._ -]/', '_', basename((string) ($doc['nom_fichier'] ?: $fichier)));

session_write_close(); // libère la session pendant l'envoi du fichier

header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . $nom . '"');
header('Content-Length: ' . filesize($fichier));
header('X-Content-Type-Options: nosniff');
readfile($fichier);
exit;