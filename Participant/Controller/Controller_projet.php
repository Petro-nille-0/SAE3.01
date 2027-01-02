<?php
require_once __DIR__ . '/../Model/Model_Experimentation.php';
require_once __DIR__ . '/../Model/Model_Inscription.php';
require_once __DIR__ . '/../Model/Model_Utilisateur.php';
require_once __DIR__ . '/../Model/Model_Notifications.php';
require_once __DIR__ . '/../Model/Model_Document.php';
$conn   = connect();
$idUser = $_SESSION['id'];

$exp = getExperimentation($conn, $_GET['id'] ?? '');
if ($exp === null) {
    header('Location: index.php?page=experiences');
    exit;
}

$urlProjet          = 'index.php?page=projet&id=' . urlencode($exp['id_exp']);
$validation         = $exp['inscription_avec_validation'] === 'OUI';
$consentementRequis = $exp['consentement_requis'] === 'OUI';

// Jeton anti-CSRF
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf'];

// Durée d'une session (affichage)
$minutes = 0;
if ($exp['duree_session_min']) {
    [$h, $m] = array_map('intval', explode(':', $exp['duree_session_min']));
    $minutes = $h * 60 + $m;
}
$duree = $minutes === 0 ? '' : (($minutes >= 60 && $minutes % 60 === 0) ? ($minutes / 60) . ' h' : $minutes . ' min');

// Inscription / désinscription (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $flash = ['type' => 'erreur', 'texte' => 'Session expirée, veuillez réessayer.'];

    // Pour prévenir l'équipe de l'expérimentation (lien relatif à l'espace chercheur)
    $profilCourant = getProfil($conn, $idUser);
    $nomComplet    = trim(($profilCourant['prenom_utilisateur'] ?? '') . ' ' . ($profilCourant['nom_utilisateur'] ?? ''));
    $lienEquipe    = 'inscriptions.php?id=' . rawurlencode($exp['id_exp']);

    if (hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $flash     = ['type' => 'erreur', 'texte' => 'Action non reconnue.'];
        $idCreneau = trim((string) ($_POST['creneau'] ?? ''));
        $action    = $_POST['action'] ?? '';

        if ($action === 'inscrire') {
            $consentement = isset($_POST['consentement']);
            $creneau      = getCreneau($conn, $idCreneau, $exp['id_exp']);
            $erreur       = null;

            try {
                if ($creneau === null) {
                    $erreur = 'Créneau introuvable.';
                } else {
                    $erreur = verifierEligibilite($exp, getProfil($conn, $idUser), $consentement)
                        ?? inscrireCreneau($conn, $idCreneau, $exp, $idUser, $validation ? 'en_attente' : 'validee', $consentement);
                }
            } catch (PDOException $e) {
                $erreur = 'Impossible de vous inscrire pour le moment.';
            }

            if ($erreur !== null) {
                $flash = ['type' => 'erreur', 'texte' => $erreur];
            } else {
                // Inscription réussie : on prévient l'utilisateur par une notification
                $quand = date('d/m/Y', strtotime($creneau['date_creneau']))
                       . ' de ' . substr($creneau['heure_debut'], 0, 5) . ' à ' . substr($creneau['heure_fin'], 0, 5);
                if ($validation) {
                    creerNotification($conn, $idUser, 'systeme',
                        'Demande d’inscription envoyée : ' . $exp['titre_exp'],
                        'Votre demande pour le créneau du ' . $quand . ' est en attente de validation.',
                        false, $urlProjet);
                    $flash = ['type' => 'succes', 'texte' => 'Votre demande est enregistrée, elle doit être validée.'];
                    notifierPlusieurs($conn, idsChercheursExperience($conn, $exp['id_exp']), 'systeme',
                        'Nouvelle demande d’inscription : ' . $exp['titre_exp'],
                        $nomComplet . ' demande à participer au créneau du ' . $quand . '.',
                        $lienEquipe, $idUser);
                } else {
                    creerNotification($conn, $idUser, 'systeme',
                        'Inscription confirmée : ' . $exp['titre_exp'],
                        'Vous êtes inscrit au créneau du ' . $quand . '.',
                        false, $urlProjet);
                    $flash = ['type' => 'succes', 'texte' => 'Inscription confirmée.'];
                    notifierPlusieurs($conn, idsChercheursExperience($conn, $exp['id_exp']), 'systeme',
                        'Nouvelle inscription : ' . $exp['titre_exp'],
                        $nomComplet . ' s’est inscrit(e) au créneau du ' . $quand . '.',
                        $lienEquipe, $idUser);
                }
            }

        } elseif ($action === 'desinscrire') {
            $creneau = getCreneau($conn, $idCreneau, $exp['id_exp']);
            if ($creneau !== null && annulerInscription($conn, $idCreneau, $idUser)) {
                $flash = ['type' => 'succes', 'texte' => 'Votre inscription a été annulée.'];
                $quand = date('d/m/Y', strtotime($creneau['date_creneau']))
                       . ' de ' . substr($creneau['heure_debut'], 0, 5) . ' à ' . substr($creneau['heure_fin'], 0, 5);
                notifierPlusieurs($conn, idsChercheursExperience($conn, $exp['id_exp']), 'systeme',
                    'Inscription annulée : ' . $exp['titre_exp'],
                    $nomComplet . ' a annulé son inscription au créneau du ' . $quand . '.',
                    $lienEquipe, $idUser);
            } else {
                $flash = ['type' => 'erreur', 'texte' => 'Impossible d’annuler cette inscription.'];
            }
        }
    }

    $_SESSION['flash_creneau'] = $flash;
    header('Location: ' . $urlProjet . '#creneaux');
    exit;
}

$flash = $_SESSION['flash_creneau'] ?? null;
unset($_SESSION['flash_creneau']);

// Créneaux à afficher
$creneauxBruts = getCreneaux($conn, $exp['id_exp'], $idUser);
$creneaux = [];
foreach ($creneauxBruts as $c) {
    $creneaux[] = [
        'id'         => $c['id_creneau'],
        'date'       => date('d/m/Y', strtotime($c['date_creneau'])),
        'heure'      => substr($c['heure_debut'], 0, 5) . ' – ' . substr($c['heure_fin'], 0, 5),
        'places'     => max(0, (int) $c['nb_places'] - (int) $c['inscrits']),
        'mon_statut' => $c['mon_statut'],
    ];
}
$joursAvecCreneau = array_unique(array_column($creneauxBruts, 'date_creneau'));

// Informations de la page
$statuts      = ['en_cours' => 'En cours', 'planifiee' => 'Planifiée', 'terminee' => 'Terminée'];
$retributions = ['bon_achat' => 'Bon d’achat', 'virement' => 'Virement', 'aucune' => 'Aucune'];

function dateFr(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : '—'; }

$nb = (int) $exp['nb_sessions'];
$projet = [
    'titre'       => $exp['titre_exp'],
    'description' => $exp['description_exp'] ?? '',
    'periode'     => 'Du ' . dateFr($exp['date_debut_exp']) . ' au ' . dateFr($exp['date_fin_exp']),
    'sessions'    => $nb . ' session' . ($nb > 1 ? 's' : '') . ($duree ? ' de ' . $duree : ''),
    'statut'      => $statuts[$exp['statut_exp']] ?? (string) $exp['statut_exp'],
    'retribution' => $retributions[$exp['type_retribution']] ?? 'Aucune',
    'termine'     => $exp['statut_exp'] === 'terminee',
];

$typesDocument = [
    'notice'        => 'Notice d’information',
    'consentement'  => 'Consentement',
    'protocole'     => 'Protocole',
    'questionnaire' => 'Questionnaire',
];
foreach (getDocumentsPublics($conn, $exp['id_exp']) as $d) {
    $livrables[] = [
        'titre'       => $d['titre_document'],
        'description' => ($typesDocument[$d['type_document']] ?? ucfirst((string) $d['type_document']))
                       . ($d['date_ajout_document'] ? ' · ajouté le ' . dateFr($d['date_ajout_document']) : ''),
        'format'      => strtoupper(pathinfo((string) $d['nom_fichier'], PATHINFO_EXTENSION)),
        'url'         => 'index.php?page=telechargement&id=' . urlencode($d['id_document']),
    ];
}
// Calendrier : par défaut le mois du premier créneau disponible
$debutExp   = $exp['date_debut_exp'];
$moisDefaut = $creneauxBruts ? substr($creneauxBruts[0]['date_creneau'], 0, 7)
                             : ($debutExp ? substr($debutExp, 0, 7) : date('Y-m'));
$moisParam  = $_GET['mois'] ?? $moisDefaut;
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $moisParam)) {
    $moisParam = $moisDefaut;
}
$noms = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin',
         'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

$premier   = new DateTimeImmutable($moisParam . '-01');
$titreMois = $noms[(int) $premier->format('n') - 1] . ' ' . $premier->format('Y');
$lienMois  = fn(string $mois): string => $urlProjet . '&mois=' . $mois;
$urlPrecedent = $lienMois($premier->modify('-1 month')->format('Y-m'));
$urlSuivant   = $lienMois($premier->modify('+1 month')->format('Y-m'));

$debut      = $premier->modify('-' . ((int) $premier->format('N') - 1) . ' days');
$aujourdhui = date('Y-m-d');

$jours = [];
for ($i = 0; $i < 42; $i++) {
    $d   = $debut->modify("+$i days");
    $iso = $d->format('Y-m-d');
    $dansMois = $d->format('Y-m') === $moisParam;

    $classes = ['jour'];
    if ((int) $d->format('N') >= 6)                           $classes[] = 'weekend';
    if (!$dansMois)                                           $classes[] = 'hors-mois';
    if ($iso === $aujourdhui)                                 $classes[] = 'aujourdhui';
    if ($dansMois && in_array($iso, $joursAvecCreneau, true)) $classes[] = 'creneau';
    $jours[] = ['num' => $d->format('j'), 'classes' => implode(' ', $classes)];
}

require __DIR__ . '/../View/View_projet.php';