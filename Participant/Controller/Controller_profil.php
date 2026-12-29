<?php
require_once __DIR__ . '/../Model/Model_Utilisateur.php';

$conn = connect();
$id   = $_SESSION['id'];

$profil = getProfil($conn, $id);
if ($profil === null) {
    header('Location: index.php?page=deconnexion');
    exit;
}

// Jeton anti-CSRF : empêche un autre site de déclencher ces modifications à ta place
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf'];

$succes = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$erreurInfos = '';
$erreurMdp   = '';

// Valeurs du formulaire : celles de la base, ou celles saisies en cas d'erreur
$v = [
    'nom'            => $profil['nom_utilisateur'],
    'prenom'         => $profil['prenom_utilisateur'],
    'date_naissance' => (string) $profil['date_naissance'],
    'genre'          => (string) $profil['genre'],
    'contraintes'    => (string) $profil['contraintes_specifiques'],
    'email_contact'  => (string) $profil['email_contact'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = hash_equals($csrf, $_POST['csrf'] ?? '') ? ($_POST['action'] ?? '') : 'invalide';

    if ($action === 'invalide') {
        $erreurInfos = 'Session expirée, veuillez réessayer.';

    } elseif ($action === 'infos') {
        foreach ($v as $cle => $_) {
            $v[$cle] = trim($_POST[$cle] ?? '');
        }
        $date = DateTimeImmutable::createFromFormat('Y-m-d', $v['date_naissance']);

        if ($v['nom'] === '' || $v['prenom'] === '') {
            $erreurInfos = 'Le nom et le prénom sont obligatoires.';
        } elseif (mb_strlen($v['nom']) > 50 || mb_strlen($v['prenom']) > 50) {
            $erreurInfos = 'Le nom et le prénom ne doivent pas dépasser 50 caractères.';
        } elseif (!$date || $date->format('Y-m-d') !== $v['date_naissance'] || $date > new DateTimeImmutable('today')) {
            $erreurInfos = 'Date de naissance invalide.';
        } elseif (!in_array($v['genre'], ['F', 'M', 'A'], true)) {
            $erreurInfos = 'Veuillez choisir un genre.';
        } elseif ($v['email_contact'] !== '' && !filter_var($v['email_contact'], FILTER_VALIDATE_EMAIL)) {
            $erreurInfos = 'Adresse e-mail de contact invalide.';
        } else {
            try {
                modifierProfil($conn, $id, $v);
                $_SESSION['prenom'] = $v['prenom'];
                $_SESSION['flash']  = 'Vos informations ont été enregistrées.';
                header('Location: index.php?page=profil');
                exit;
            } catch (PDOException $e) {
                $erreurInfos = 'Impossible d’enregistrer pour le moment.';
            }
        }

    } elseif ($action === 'mdp') {
        $actuel    = $_POST['mdp_actuel'] ?? '';
        $nouveau   = $_POST['mdp_nouveau'] ?? '';
        $confirmer = $_POST['mdp_confirmer'] ?? '';

        if (!checkUserPassword($conn, $profil['email_utilisateur'], $actuel)) {
            $erreurMdp = 'Le mot de passe actuel est incorrect.';
        } elseif (strlen($nouveau) < 8) {
            $erreurMdp = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        } elseif ($nouveau !== $confirmer) {
            $erreurMdp = 'Les deux nouveaux mots de passe ne correspondent pas.';
        } elseif ($nouveau === $actuel) {
            $erreurMdp = 'Le nouveau mot de passe doit être différent de l’ancien.';
        } else {
            modifierMotDePasse($conn, $id, $nouveau);
            session_regenerate_id(true);
            $_SESSION['flash'] = 'Votre mot de passe a été modifié.';
            header('Location: index.php?page=profil');
            exit;
        }
    }
}

// Affichage
$genres      = ['F' => 'Femme', 'M' => 'Homme', 'A' => 'Autre'];
$roleLibelle = ucfirst(str_replace('_', ' ', (string) $profil['role_utilisateur']));
$nomComplet  = $profil['prenom_utilisateur'] . ' ' . $profil['nom_utilisateur'];

require __DIR__ . '/../View/View_profil.php';