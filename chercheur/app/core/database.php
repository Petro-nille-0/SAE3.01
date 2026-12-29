<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

function inserer_avec_id(string $table, string $colId, string $prefixe, array $donnees, int $largeur = 2): string
{
    $pdo = db();
    $debut = strlen($prefixe) + 1;
    $sqlId = "SELECT COALESCE(MAX(CAST(SUBSTRING($colId, $debut) AS UNSIGNED)), 0) + 1 FROM $table";
    $colonnes = implode(', ', array_merge([$colId], array_keys($donnees)));
    $marques = implode(', ', array_fill(0, count($donnees) + 1, '?'));
    $ins = $pdo->prepare("INSERT INTO $table ($colonnes) VALUES ($marques)");

    for ($essai = 0; $essai < 5; $essai++) {
        $id = $prefixe . str_pad((string) (int) $pdo->query($sqlId)->fetchColumn(), $largeur, '0', STR_PAD_LEFT);
        try {
            $ins->execute([$id, ...array_values($donnees)]);
            return $id;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }
        }
    }
    throw new RuntimeException('Impossible de générer un identifiant pour ' . $table . '.');
}
