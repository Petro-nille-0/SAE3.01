<?php
// Connexion à la base `sae` avec le compte limité admin_sae (role_admin).


const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'sae';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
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
    return $pdo;
}
