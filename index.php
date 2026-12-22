<?php
declare(strict_types=1);

// Si le serveur pointe sur la racine du projet : on redirige vers le dossier public/.
header('Location: public/experimentations.php');
exit;
