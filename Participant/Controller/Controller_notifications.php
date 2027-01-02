<?php
require_once __DIR__ . '/../Model/Model_Notifications.php';

$conn = connect();
$id   = $_SESSION['id'];

// Actions de lecture (en POST, car elles modifient la base)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['lire'])) {
        marquerLue($conn, (int) $_POST['lire'], $id);
    } elseif (isset($_POST['tout_lire'])) {
        marquerToutesLues($conn, $id);
    }
    header('Location: index.php?page=notifications');
    exit;
}

$recherche = trim($_GET['q'] ?? '');
$filtres = [
    'retard'    => isset($_GET['retard']),
    'directeur' => isset($_GET['directeur']),
    'systeme'   => isset($_GET['systeme']),
    'chercheur' => isset($_GET['chercheur']),
    'admin'     => isset($_GET['admin']),
];

$emetteurs = ['systeme' => 'Système', 'directeur' => 'Directeur de laboratoire',
              'chercheur' => 'Enseignant-chercheur', 'admin' => 'Administrateur'];

$notifications = [];
foreach (getNotifications($conn, $id, $filtres + ['recherche' => $recherche]) as $n) {
    $notifications[] = [
        'id'       => (int) $n['id_notification'],
        'emetteur' => $emetteurs[$n['emetteur']] ?? $n['emetteur'],
        'titre'    => $n['titre'],
        'message'  => $n['message'],
        'lien'     => $n['lien'],
        'lue'      => (bool) $n['lue'],
        'retard'   => (bool) $n['est_retard'],
        'date'     => date('d/m/Y à H:i', strtotime($n['date_creation'])),
    ];
}

require __DIR__ . '/../View/View_notifications.php';