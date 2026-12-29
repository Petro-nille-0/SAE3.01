<?php
declare(strict_types=1);

/** Connexion PDO unique, partagée par tous les modèles : Database::pdo(). */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = require APP . '/config/database.php';
            $dsn = 'mysql:host=' . $c['hote'] . ';port=' . $c['port'] . ';dbname=' . $c['base'] . ';charset=utf8mb4';
            try {
                self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                error_log('Connexion BDD impossible : ' . $e->getMessage());
                http_response_code(500);
                exit('Service momentanément indisponible.');
            }
        }
        return self::$pdo;
    }

    /** SELECT COUNT(*) (ou toute requête retournant un entier). */
    public static function compter(string $sql, array $params = []): int
    {
        $st = self::pdo()->prepare($sql);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }
}
