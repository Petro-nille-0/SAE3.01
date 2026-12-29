<?php
// Paramètres de connexion à la base.
// En production : définir SAE_DB_USER / SAE_DB_PASS (variables d'environnement Apache/PHP-FPM)
// et utiliser un compte MySQL limité plutôt que root.
return [
    'hote' => getenv('SAE_DB_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('SAE_DB_PORT') ?: 3306),
    'base' => getenv('SAE_DB_NAME') ?: 'sae',
    'user' => getenv('SAE_DB_USER') ?: 'root',
    'pass' => getenv('SAE_DB_PASS') !== false ? getenv('SAE_DB_PASS') : '',
];
