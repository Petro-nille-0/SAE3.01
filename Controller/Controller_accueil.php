<?php
require_once __DIR__ . '/../Model/Model_Notifications.php';

$prenom = $_SESSION['prenom'] ?? '';
$notifsRecentes = getNotifications(connect(), $_SESSION['id'], ['non_lues' => true, 'limite' => 2]);

require __DIR__ . '/../View/View_accueil.php';