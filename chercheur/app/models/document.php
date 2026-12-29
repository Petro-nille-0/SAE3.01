<?php
declare(strict_types=1);

const DOCUMENT_MAX    = 50;

const DOCUMENT_TYPES  = [
    'protocole'     => 'Protocole expérimental',
    'questionnaire' => 'Questionnaire',
    'consentement'  => 'Fiche de consentement',
    'notice'        => 'Notice d’information',
    'administratif' => 'Document administratif',
];

function ressources_chargees(string $idExp): array
{
    $st = db()->prepare(
        'SELECT id_document, titre_document, type_document, nom_fichier, chemin_fichier, date_ajout_document
         FROM document
         WHERE id_exp = ?
         ORDER BY CAST(SUBSTRING(id_document, 2) AS UNSIGNED), id_document'
    );
    $st->execute([$idExp]);
    return $st->fetchAll();
}

function ressource_vers_ligne(array $r): array
{
    $nom  = (string) ($r['nom_fichier'] ?? '');
    $type = (string) ($r['type_document'] ?? '');
    $ext  = strtoupper(pathinfo($nom, PATHINFO_EXTENSION));
    $libelle = DOCUMENT_TYPES[$type] ?? ($type === 'ressource' || $type === '' ? 'Fichier' . ($ext !== '' ? ' ' . $ext : '') : ucfirst($type));

    $dateBrute = (string) ($r['date_ajout_document'] ?? '');
    $date = DateTimeImmutable::createFromFormat('Y-m-d', $dateBrute);

    return [
        'nom'  => $nom !== '' ? $nom : (string) ($r['titre_document'] ?? ''),
        'desc' => $libelle . ' · ajouté le ' . ($date ? $date->format('d/m/Y') : $dateBrute),
        'url'  => (string) ($r['chemin_fichier'] ?? ''),
        'id'   => (string) ($r['id_document'] ?? ''),
    ];
}

function ajouter_document(string $titre, string $type, string $nom, string $chemin, string $idExp, string $idUti): array
{
    $ligne = [
        'titre_document'      => $titre,
        'type_document'       => $type,
        'nom_fichier'         => $nom,
        'chemin_fichier'      => $chemin,
        'date_ajout_document' => date('Y-m-d'),
        'id_exp'              => $idExp,
        'id_utilisateur'      => $idUti,
    ];
    $id = inserer_avec_id('document', 'id_document', 'D', $ligne);
    return ['id_document' => $id] + $ligne;
}

function supprimer_fichier_ressource(string $chemin): void
{
    if (str_starts_with($chemin, RESSOURCES_WEB)) {
        $fichier = RESSOURCES_DIR . '/' . basename($chemin);
        if (is_file($fichier)) {
            @unlink($fichier);
        }
    }
}

function supprimer_document(string $id, string $idExp): bool
{
    $pdo = db();
    $st = $pdo->prepare('SELECT chemin_fichier FROM document WHERE id_document = ? AND id_exp = ?');
    $st->execute([$id, $idExp]);
    $chemin = $st->fetchColumn();
    if ($chemin === false) {
        return false;
    }

    $pdo->prepare('DELETE FROM document WHERE id_document = ? AND id_exp = ?')->execute([$id, $idExp]);
    supprimer_fichier_ressource((string) $chemin);
    return true;
}
