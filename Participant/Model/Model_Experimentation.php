<?php
require_once __DIR__ . '/Model_BDD.php';

function getExperimentations(PDO $conn, string $recherche = '', bool $enCours = false,
                             bool $archives = false, bool $retribution = false): array {
    $sql = 'SELECT id_exp, titre_exp, description_exp, statut_exp, date_creation_exp,
                   type_retribution, montant_retribution_prevu
            FROM experimentation';
    $where  = [];
    $params = [];

    if ($recherche !== '') {
        $where[]  = 'titre_exp LIKE ?';
        $params[] = '%' . $recherche . '%';
    }

    $statuts = [];
    if ($enCours)  $statuts[] = 'en_cours';
    if ($archives) $statuts[] = 'terminee';
    if ($statuts) {
        $where[] = 'statut_exp IN (' . implode(',', array_fill(0, count($statuts), '?')) . ')';
        $params  = array_merge($params, $statuts);
    }

    if ($retribution) {
        $where[] = "type_retribution IS NOT NULL AND type_retribution <> 'aucune'";
    }

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY date_creation_exp DESC';

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getExperimentation(PDO $conn, string $id): ?array {
    $stmt = $conn->prepare('SELECT * FROM experimentation WHERE id_exp = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}
function getExperimentationsRecentes(PDO $conn, int $limite = 3): array {
    $stmt = $conn->query(
        "SELECT id_exp, titre_exp, statut_exp, date_creation_exp
         FROM experimentation
         WHERE COALESCE(statut_exp, '') <> 'terminee'
         ORDER BY date_creation_exp DESC
         LIMIT " . max(1, $limite)
    );
    return $stmt->fetchAll();
}