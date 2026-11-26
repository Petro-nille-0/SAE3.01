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
   /*function checkUser($identifiant, $mdp){
        $stmtcheck = 'SELECT email_utilisateur FROM utilisateur';
        foreach($conn -> query($stmtcheck) as $row){
            if($row[email_utilisateur] == $identifiant){
                if(checkPassword($identifiant, $mdp) == true){
                    return true;
                }
                else{
                    return false;
                }
            }
        }

        return false;
   }
   function checkPassword ($identifiant, $mdp){
        $stmtPass = 'SELECT mot_de_pase_hash FROM utilisateur WHERE email_utilisateur = '.$identifiant;
        $resultat = query($stmtPass);
        if($resultat == null){
            return false;
        }else if(password_verify($resultat, $mdp)){
            return true;
        } else{
            return false;
        }
   }*/
  function checkUser(PDO $conn, string $identifiant, string $mdp): bool {
    $stmt = $conn->prepare('SELECT mot_de_passe_hash FROM utilisateur WHERE email_utilisateur = ?');
    $stmt->execute([$identifiant]);
    $hash = $stmt->fetchColumn(); // false si l'utilisateur n'existe pas

    if ($hash === false) {
        return false;
    }
    return password_verify($mdp, $hash);
}

?>
 

