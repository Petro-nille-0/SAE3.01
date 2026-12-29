<?php
declare(strict_types=1);
// Définit (ou réinitialise) le mot de passe d'un compte, en ligne de commande uniquement.
// Usage :  php outils/definir-mot-de-passe.php <id_utilisateur> <nouveau_mot_de_passe>
// Sert à amorcer le premier compte administrateur.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI uniquement.');
}
require dirname(__DIR__) . '/app/core/bootstrap.php';

if ($argc !== 3 || strlen($argv[2]) < 8) {
    fwrite(STDERR, "Usage : php definir-mot-de-passe.php <id_utilisateur> <mot_de_passe (8 car. min)>\n");
    exit(1);
}
echo Utilisateur::definirMotDePasse($argv[1], $argv[2]) ? "Mot de passe mis à jour.\n" : "Aucun utilisateur avec cet identifiant.\n";
