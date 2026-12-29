<?php
require_once __DIR__ . '/../Model/Model_Notifications.php';
require_once __DIR__ . '/../Model/Model_Experimentation.php';
require_once __DIR__ . '/../Model/Model_Inscription.php';

$conn   = connect();
$idUser = $_SESSION['id'];
$prenom = $_SESSION['prenom'] ?? '';

$statuts = ['en_cours' => 'En cours', 'planifiee' => 'Planifiée', 'terminee' => 'Terminée'];

// Expériences récentes (liens vers leur page)
$experiencesRecentes = [];
foreach (getExperimentationsRecentes($conn, 3) as $e) {
    $experiencesRecentes[] = [
        'url'         => 'index.php?page=projet&id=' . urlencode($e['id_exp']),
        'titre'       => $e['titre_exp'],
        'description' => 'Date de création : '
                       . ($e['date_creation_exp'] ? date('d/m/Y', strtotime($e['date_creation_exp'])) : '—')
                       . ' · Statut : ' . ($statuts[$e['statut_exp']] ?? (string) $e['statut_exp']),
    ];
}

// Mes prochains créneaux
$mesCreneaux = [];
foreach (getMesCreneaux($conn, $idUser, 3) as $c) {
    $mesCreneaux[] = [
        'url'    => 'index.php?page=projet&id=' . urlencode($c['id_exp']) . '#creneaux',
        'titre'  => $c['titre_exp'],
        'quand'  => date('d/m/Y', strtotime($c['date_creneau']))
                  . ' · ' . substr($c['heure_debut'], 0, 5) . ' – ' . substr($c['heure_fin'], 0, 5),
        'statut' => $c['statut_inscription'] === 'validee' ? 'Inscription confirmée' : 'En attente de validation',
    ];
}

// Notifications non lues
$notifsRecentes = getNotifications($conn, $idUser, ['non_lues' => true, 'limite' => 2]);

require __DIR__ . '/../View/View_accueil.php';