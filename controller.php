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

    // "En cours" et "Archivés" : on garde les statuts cochés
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

function getExperimentationDetail(PDO $conn, string $id): ?array {
    $stmt = $conn->prepare('SELECT * FROM experimentation WHERE id_exp = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}
?>
 

