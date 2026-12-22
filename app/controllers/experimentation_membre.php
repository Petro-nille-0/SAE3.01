<?php
declare(strict_types=1);

$projet = exiger_projet();
$idExp  = $projet['id'];
$exp    = $projet['donnees'];
$urlPage = lien_projet('experimentation_membre.php', $idExp);

// =====================================================================
// Réception des formulaires
// =====================================================================
$erreursParam = [];
$erreursRestr = [];
$vals = null;    // valeurs saisies à réafficher en cas d'erreur
$valsRestr = null;
$languesCochees = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Fichier plus gros que post_max_size : PHP vide $_POST et $_FILES
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        repondre_json(['ok' => false, 'erreur' => 'Fichier trop volumineux pour la configuration du serveur.'], 413);
    }
    $action = post_texte('action');

    // ----- Ressources (appels AJAX) -----
    if ($action === 'ajout_ressource') {
        $f = $_FILES['ressource'] ?? null;
        $err = is_array($f) ? ($f['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;

        if ($err !== UPLOAD_ERR_OK) {
            $trop = in_array($err, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
            repondre_json(['ok' => false, 'erreur' => $trop ? 'Fichier trop volumineux.' : 'Le fichier n’a pas pu être envoyé.'], 400);
        }
        if ($f['size'] > RESSOURCES_MAX) {
            repondre_json(['ok' => false, 'erreur' => 'Fichier trop volumineux (10 Mo maximum).'], 413);
        }

        $nomOrigine = basename((string) $f['name']);
        $ext = strtolower(pathinfo($nomOrigine, PATHINFO_EXTENSION));
        if (!in_array($ext, RESSOURCES_EXT, true)) {
            repondre_json(['ok' => false, 'erreur' => 'Type de fichier non autorisé (' . implode(', ', RESSOURCES_EXT) . ').'], 415);
        }
        if (!is_uploaded_file($f['tmp_name'])) {
            repondre_json(['ok' => false, 'erreur' => 'Envoi invalide.'], 400);
        }
        if (!is_dir(RESSOURCES_DIR) && !mkdir(RESSOURCES_DIR, 0755, true)) {
            repondre_json(['ok' => false, 'erreur' => 'Impossible de créer le dossier de destination.'], 500);
        }
        $typeDoc = post_texte('type');
        if (!isset(DOCUMENT_TYPES[$typeDoc])) {
            $typeDoc = 'administratif';
        }

        // Nom stocké : préfixe aléatoire + nom nettoyé ; chemin_fichier est un varchar(50)
        $maxBase = DOCUMENT_MAX - strlen(RESSOURCES_WEB) - 9 - 1 - strlen($ext); // 9 = préfixe "xxxxxxxx_", 1 = le point
        $base = preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($nomOrigine, PATHINFO_FILENAME));
        $base = trim(substr((string) $base, 0, $maxBase), '._');
        $stocke = bin2hex(random_bytes(4)) . '_' . ($base !== '' ? $base : 'fichier') . '.' . $ext;

        if (!move_uploaded_file($f['tmp_name'], RESSOURCES_DIR . '/' . $stocke)) {
            repondre_json(['ok' => false, 'erreur' => 'Impossible d’enregistrer le fichier.'], 500);
        }

        // Enregistrement en base ; si ça échoue, on retire le fichier pour ne pas laisser d'orphelin
        try {
            $doc = ajouter_document(
                tronquer((string) pathinfo($nomOrigine, PATHINFO_FILENAME)),
                $typeDoc,
                tronquer($nomOrigine, DOCUMENT_MAX, $ext),
                RESSOURCES_WEB . $stocke,
                $idExp,
                USER_ID_COURANT
            );
        } catch (Throwable $ex) {
            @unlink(RESSOURCES_DIR . '/' . $stocke);
            repondre_json(['ok' => false, 'erreur' => DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible d’enregistrer le document en base de données.'], 500);
        }

        repondre_json(['ok' => true] + ressource_vers_ligne($doc));
    }

    if ($action === 'suppr_ressource') {
        $id = post_id('id');
        try {
            $supprime = $id !== '' && supprimer_document($id, $idExp);
        } catch (Throwable $ex) {
            repondre_json(['ok' => false, 'erreur' => DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible de supprimer le document.'], 500);
        }
        if (!$supprime) {
            repondre_json(['ok' => false, 'erreur' => 'Ressource introuvable.'], 404);
        }
        repondre_json(['ok' => true]);
    }

    // ----- Paramètres généraux -----
    if ($action === 'maj_parametres') {
        $vals = [];
        foreach (['titre', 'description', 'statut', 'date_debut', 'date_fin', 'duree', 'nb_sessions', 'inscription', 'type_retribution', 'montant'] as $cle) {
            $vals[$cle] = post_texte($cle);
        }
        $archivee = ($exp['statut_exp'] ?? '') === 'archivee';

        if ($vals['titre'] === '') {
            $erreursParam[] = 'Le titre est obligatoire.';
        } elseif (mb_strlen($vals['titre']) > EXP_TITRE_MAX) {
            $erreursParam[] = 'Le titre ne doit pas dépasser ' . EXP_TITRE_MAX . ' caractères.';
        }
        if (mb_strlen($vals['description']) > EXP_DESC_MAX) {
            $erreursParam[] = 'La description ne doit pas dépasser ' . EXP_DESC_MAX . ' caractères.';
        }
        if (!$archivee && !in_array($vals['statut'], ['planifiee', 'en_cours', 'terminee'], true)) {
            $erreursParam[] = 'Statut invalide.';
        }
        $debut = $vals['date_debut'] !== '' ? date_valide($vals['date_debut']) : null;
        $fin   = $vals['date_fin'] !== '' ? date_valide($vals['date_fin']) : null;
        if ($vals['date_debut'] !== '' && $debut === null) {
            $erreursParam[] = 'La date de début n’est pas valide.';
        }
        if ($vals['date_fin'] !== '' && $fin === null) {
            $erreursParam[] = 'La date de fin n’est pas valide.';
        }
        if ($debut !== null && $fin !== null && $fin < $debut) {
            $erreursParam[] = 'La date de fin doit être après la date de début.';
        }
        $duree = filter_var($vals['duree'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 600]]);
        if ($duree === false) {
            $erreursParam[] = 'La durée d’une session doit être comprise entre 1 et 600 minutes.';
        }
        $nbSessions = filter_var($vals['nb_sessions'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
        if ($nbSessions === false) {
            $erreursParam[] = 'Le nombre de sessions doit être compris entre 1 et 99.';
        }
        if (!in_array($vals['inscription'], ['OUI', 'NON'], true)) {
            $erreursParam[] = 'Choisissez si les inscriptions sont soumises à validation.';
        }
        if (!isset(EXP_TYPES_RETRIBUTION[$vals['type_retribution']])) {
            $erreursParam[] = 'Type de rétribution invalide.';
        }
        $montant = '0';
        if (isset(EXP_TYPES_RETRIBUTION[$vals['type_retribution']]) && $vals['type_retribution'] !== 'aucune') {
            if (!preg_match('/^\d{1,6}([.,]\d{1,2})?$/', $vals['montant'])) {
                $erreursParam[] = 'Le montant de la rétribution doit être un nombre positif (ex. : 15 ou 12,50).';
            } else {
                $montant = str_replace(',', '.', $vals['montant']);
            }
        }

        if (!$erreursParam) {
            try {
                maj_parametres($idExp, [
                    'titre' => $vals['titre'], 'description' => $vals['description'] !== '' ? $vals['description'] : null,
                    'statut' => $archivee ? 'archivee' : $vals['statut'], 'debut' => $debut, 'fin' => $fin,
                    'duree' => minutes_en_time((int) $duree), 'nb_sessions' => $nbSessions, 'inscription' => $vals['inscription'],
                    'type_retribution' => $vals['type_retribution'], 'montant' => $montant,
                ]);
                flash('ok', 'Les paramètres ont été enregistrés.');
                rediriger($urlPage);
            } catch (Throwable $ex) {
                $erreursParam[] = DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible d’enregistrer les paramètres.';
            }
        }
    }

    // ----- Restrictions de participation -----
    if ($action === 'maj_restrictions') {
        $valsRestr = [];
        foreach (['age_min', 'age_max', 'genre', 'lunettes', 'consentement'] as $cle) {
            $valsRestr[$cle] = post_texte($cle);
        }
        $langueIds = array_column(langues_charges(), 'id_langue');
        $languesCochees = array_values(array_intersect(
            array_map('strval', is_array($_POST['langues'] ?? null) ? $_POST['langues'] : []),
            $langueIds
        ));

        $ages = [];
        foreach (['age_min' => 'minimum', 'age_max' => 'maximum'] as $cle => $nom) {
            $ages[$cle] = null;
            if ($valsRestr[$cle] !== '') {
                $n = filter_var($valsRestr[$cle], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 120]]);
                if ($n === false) {
                    $erreursRestr[] = 'L’âge ' . $nom . ' doit être un entier entre 0 et 120.';
                } else {
                    $ages[$cle] = $n;
                }
            }
        }
        if ($ages['age_min'] !== null && $ages['age_max'] !== null && $ages['age_max'] < $ages['age_min']) {
            $erreursRestr[] = 'L’âge maximum doit être supérieur ou égal à l’âge minimum.';
        }
        if (!in_array($valsRestr['genre'], ['', 'F', 'M'], true)) {
            $erreursRestr[] = 'Genre invalide.';
        }
        if (!in_array($valsRestr['lunettes'], ['', 'OUI', 'NON'], true)) {
            $erreursRestr[] = 'Valeur invalide pour le port de lunettes.';
        }
        if (!in_array($valsRestr['consentement'], ['OUI', 'NON'], true)) {
            $erreursRestr[] = 'Valeur invalide pour le consentement.';
        }

        if (!$erreursRestr) {
            try {
                maj_restrictions($idExp, [
                    'age_min' => $ages['age_min'], 'age_max' => $ages['age_max'],
                    'genre' => $valsRestr['genre'] !== '' ? $valsRestr['genre'] : null,
                    'lunettes' => $valsRestr['lunettes'] !== '' ? $valsRestr['lunettes'] : null,
                    'consentement' => $valsRestr['consentement'],
                ], $languesCochees);
                flash('ok', 'Les restrictions de participation ont été enregistrées.');
                rediriger($urlPage . '#restrictions');
            } catch (Throwable $ex) {
                $erreursRestr[] = DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible d’enregistrer les restrictions.';
            }
        }
    }

    // ----- Archivage / suppression -----
    if (in_array($action, ['archiver', 'desarchiver'], true)) {
        archiver_experimentation($exp, $action === 'archiver');
        flash('ok', $action === 'archiver' ? 'L’expérimentation est archivée.' : 'L’expérimentation est restaurée.');
        rediriger($urlPage);
    }
    if ($action === 'supprimer') {
        try {
            supprimer_experimentation($idExp);
            flash('ok', 'L’expérimentation « ' . $exp['titre_exp'] . ' » a été supprimée.');
            rediriger('experimentations.php');
        } catch (Throwable $ex) {
            flash('erreur', DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Suppression impossible.');
            rediriger($urlPage);
        }
    }
}

// =====================================================================
// Valeurs affichées (base de données, ou saisie en cas d'erreur)
// =====================================================================
$archivee = ($exp['statut_exp'] ?? '') === 'archivee';
$statutCourant = (string) ($exp['statut_exp'] ?? '');
if (!isset(EXP_STATUTS[$statutCourant])) {
    $statutCourant = statut_selon_dates($exp['date_debut_exp'] ?? null, $exp['date_fin_exp'] ?? null);
}
$vals ??= [
    'titre'            => (string) $exp['titre_exp'],
    'description'      => (string) ($exp['description_exp'] ?? ''),
    'statut'           => $statutCourant,
    'date_debut'       => (string) ($exp['date_debut_exp'] ?? ''),
    'date_fin'         => (string) ($exp['date_fin_exp'] ?? ''),
    'duree'            => (string) (duree_en_minutes($exp['duree_session_min'] ?? null) ?? ''),
    'nb_sessions'      => (string) ($exp['nb_sessions'] ?? ''),
    'inscription'      => ($exp['inscription_avec_validation'] ?? 'OUI') === 'NON' ? 'NON' : 'OUI',
    'type_retribution' => isset(EXP_TYPES_RETRIBUTION[$exp['type_retribution'] ?? '']) ? (string) $exp['type_retribution'] : 'aucune',
    'montant'          => (string) ($exp['montant_retribution_prevu'] ?? '0'),
];
$valsRestr ??= [
    'age_min'      => (string) ($exp['age_min'] ?? ''),
    'age_max'      => (string) ($exp['age_max'] ?? ''),
    'genre'        => (string) ($exp['genre_requis'] ?? ''),
    'lunettes'     => (string) ($exp['lunettes_requis'] ?? ''),
    'consentement' => ($exp['consentement_requis'] ?? 'OUI') === 'NON' ? 'NON' : 'OUI',
];
$langues = langues_charges();
$languesCochees ??= array_map('strval', langues_experimentation($idExp));

$ressources = array_map('ressource_vers_ligne', ressources_chargees($idExp));

require VIEWS_DIR . '/pages/experimentation_membre.php';
