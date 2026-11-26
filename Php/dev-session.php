<?php
// TEMPORAIRE : à supprimer dès que la vraie connexion marche
session_start();
$_SESSION['id_utilisateur'] = 'U05';
$_SESSION['role'] = 'admin';
header('Location: TableauDeBord.php');