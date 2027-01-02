<?php
require_once __DIR__ . '/../Model/Model_Notifications.php';
require_once __DIR__ . '/../Model/Model_Utilisateur.php';

$erreur = '';
$consentement = false;
$v = ['nom' => '', 'prenom' => '', 'email' => '', 'date_naissance' => '', 'genre' => '', 'contraintes' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $cle => $_) {
        $v[$cle] = trim($_POST[$cle] ?? '');
    }
    $mdp  = $_POST['mot_de_passe'] ?? '';
    $mdp2 = $_POST['mot_de_passe2'] ?? '';
    $consentement = isset($_POST['consentement']);
    $date = DateTimeImmutable::createFromFormat('Y-m-d', $v['date_naissance']);

    // On vérifie que chaque champ est bel et bien rempli.
    if ($v['nom'] === '' || $v['prenom'] === '') {
        $erreur = 'Le nom et le prénom sont obligatoires.';
    } elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Adresse e-mail invalide.';
    } elseif (!$date || $date->format('Y-m-d') !== $v['date_naissance'] || $date > new DateTimeImmutable('today')) {
        $erreur = 'Date de naissance invalide.';
    } elseif (!in_array($v['genre'], ['F', 'M', 'A'], true)) {
        $erreur = 'Veuillez choisir un genre.';
    } elseif (strlen($mdp) < 8) {
        $erreur = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($mdp !== $mdp2) {
        $erreur = 'Les deux mots de passe ne correspondent pas.';
    } elseif (!$consentement) {
        $erreur = 'Vous devez accepter le traitement de vos données (RGPD).';
    } else {
        // On créé le compte
        $conn = connect();
        if (emailExiste($conn, $v['email'])) {
            $erreur = 'Un compte existe déjà avec cette adresse e-mail.';
        } else {
            try {
                // Le compte doit exister avant les notifications qui s'y rattachent
                creerUtilisateur($conn, $v + ['mot_de_passe' => $mdp]);
                $idNouveau = getIdUtilisateur($conn, $v['email']);
                creerNotification(
                    $conn,
                    $idNouveau,
                    'systeme',
                    'Bienvenue sur UMLAB',
                    'Votre compte a bien été créé. Vous pouvez consulter les expériences et vous inscrire à un créneau.',
                    false,
                    'index.php?page=experiences'
                );
                // Les administrateurs sont prévenus (lien relatif à l'espace admin)
                notifierPlusieurs($conn, idsUtilisateursRole($conn, 'admin'), 'systeme',
                    'Nouveau compte participant',
                    trim($v['prenom'] . ' ' . $v['nom']) . ' (' . $v['email'] . ') vient de créer un compte.',
                    'index.php?page=utilisateurs', $idNouveau);
                header('Location: index.php?page=connexion&inscrit=1');
                exit;
            } catch (PDOException $e) {
                $erreur = 'Impossible de créer le compte pour le moment.';
            }
        }
    }
}

require __DIR__ . '/../View/View_inscription.php';
