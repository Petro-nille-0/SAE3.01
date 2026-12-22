<?php
declare(strict_types=1);

// Modèle « Document » : ressources d'une expérimentation (table document + fichiers importés).

const DOCUMENT_MAX    = 50; // taille des colonnes varchar(50) de la table document

const DOCUMENT_TYPES  = [   // type_document => libellé
    'protocole'     => 'Protocole expérimental',
    'questionnaire' => 'Questionnaire',
    'consentement'  => 'Fiche de consentement',
    'notice'        => 'Notice d’information',
    'administratif' => 'Document administratif',
];

/** Lit les documents d'une expérimentation (du plus ancien au plus récent). */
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

/** Convertit une ligne de la table document en ligne affichable. */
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
        'id'   => (string) ($r['id_document'] ?? ''), // id_document : sert à la suppression
    ];
}

/** Ajoute un document en base et renvoie la ligne insérée (identifiants D01, D02…). */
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

/** Retire du disque un fichier importé par la page (les chemins externes ne sont pas touchés). */
function supprimer_fichier_ressource(string $chemin): void
{
    if (str_starts_with($chemin, RESSOURCES_WEB)) {
        $fichier = RESSOURCES_DIR . '/' . basename($chemin);
        if (is_file($fichier)) {
            @unlink($fichier);
        }
    }
}

/** Supprime un document (ligne en base + fichier s'il a été importé). Renvoie false s'il n'existe pas. */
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
