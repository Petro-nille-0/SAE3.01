<?php

    function connect(){
        $host = 'localhost';
        $dbname = 'sae';
        $username = 'root';
        $password = '';
        $charset = 'utf8mb4';

        $dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

        $options = [
         PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            return new PDO($dsn, $username, $password, $options);
        }   
        catch (PDOException $e) {
            die('Erreur de connexion : ' . $e->getMessage());
        }
    }
  
  function checkUser(PDO $conn, string $identifiant, string $mdp): bool {
    $stmt = $conn->prepare('SELECT mot_de_passe_hash FROM utilisateur WHERE email_utilisateur = ?');
    $stmt->execute([$identifiant]);
    $hash = $stmt->fetchColumn(); // false si l'utilisateur n'existe pas

    if ($hash === false) {
        return false;
    }
    return password_verify($mdp, $hash);
}
    function checkName(PDO $conn, string $identifiant): String{
        $stmt = $conn->prepare('SELECT prenom_utilisateur FROM utilisateur WHERE email_utilisateur = ?');
        $stmt->execute([$identifiant]);
        $name = $stmt->fetchColumn();

        return $name;
    }
?>
 

