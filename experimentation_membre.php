<?php
declare(strict_types=1);

require_once __DIR__ . '/commun.php';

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

page_debut($projet['titre'] . ' – Paramètres', 'Paramètres', 'infos');
?>
            <div class="colonnes">
                <div class="div-2">
                    <!--Paramètres généraux-->
                    <form class="div-3" id="parametres" method="post" action="<?= e($urlPage) ?>">
                        <div class="text-wrapper-3">Paramètres de l’expérimentation</div>
                        <?php foreach ($erreursParam as $erreur): ?>
                        <div class="text-wrapper-4 message-erreur" role="alert"><?= e($erreur) ?></div>
                        <?php endforeach; ?>
                        <input type="hidden" name="action" value="maj_parametres">
                        <?php
                        champ_formulaire('titre', 'Titre', $vals['titre'], ['requis' => true, 'max' => EXP_TITRE_MAX]);
                        champ_formulaire('description', 'Description', $vals['description'], ['max' => EXP_DESC_MAX, 'aide' => EXP_DESC_MAX . ' caractères maximum.']);
                        ?>
                        <div class="ligne-de-champs">
                            <?php
                            champ_formulaire('date_debut', 'Date de début', $vals['date_debut'], ['type' => 'date']);
                            champ_formulaire('date_fin', 'Date de fin', $vals['date_fin'], ['type' => 'date']);
                            ?>
                        </div>
                        <?php if ($archivee): ?>
                        <div class="text-wrapper-4">Cette expérimentation est archivée : restaurez-la pour changer son statut.</div>
                        <?php else:
                            champ_formulaire('statut', 'Statut', $vals['statut'], ['options' => array_diff_key(EXP_STATUTS, ['archivee' => 1])]);
                        endif; ?>
                        <div class="ligne-de-champs">
                            <?php
                            champ_formulaire('duree', 'Durée d’une session (minutes)', $vals['duree'], ['type' => 'number', 'requis' => true, 'min' => 1, 'maxval' => 600]);
                            champ_formulaire('nb_sessions', 'Nombre de sessions', $vals['nb_sessions'], ['type' => 'number', 'requis' => true, 'min' => 1, 'maxval' => 99]);
                            ?>
                        </div>
                        <div class="ligne-de-champs">
                            <?php
                            champ_formulaire('type_retribution', 'Rétribution', $vals['type_retribution'], ['options' => EXP_TYPES_RETRIBUTION]);
                            champ_formulaire('montant', 'Montant prévu par participant', $vals['montant'], ['type' => 'text', 'max' => 10, 'aide' => 'Ignoré si aucune rétribution.']);
                            ?>
                        </div>
                        <?php champ_formulaire('inscription', 'Inscription des participants', $vals['inscription'], ['options' => ['OUI' => 'Avec validation par le chercheur', 'NON' => 'Sans validation']]); ?>
                        <div class="div">
                            <button type="submit" class="div-wrapper-3 bouton-submit"><span class="text-wrapper-2">Enregistrer les paramètres</span></button>
                        </div>
                    </form>

                    <!--Restrictions de participation-->
                    <form class="div-3" id="restrictions" method="post" action="<?= e($urlPage) ?>#restrictions">
                        <div class="text-wrapper-3">Restrictions de participation</div>
                        <?php foreach ($erreursRestr as $erreur): ?>
                        <div class="text-wrapper-4 message-erreur" role="alert"><?= e($erreur) ?></div>
                        <?php endforeach; ?>
                        <input type="hidden" name="action" value="maj_restrictions">
                        <div class="ligne-de-champs">
                            <?php
                            champ_formulaire('age_min', 'Âge minimum', $valsRestr['age_min'], ['type' => 'number', 'min' => 0, 'maxval' => 120]);
                            champ_formulaire('age_max', 'Âge maximum', $valsRestr['age_max'], ['type' => 'number', 'min' => 0, 'maxval' => 120]);
                            ?>
                        </div>
                        <div class="ligne-de-champs">
                            <?php
                            champ_formulaire('genre', 'Genre', $valsRestr['genre'], ['options' => ['' => 'Indifférent', 'F' => 'Femmes uniquement', 'M' => 'Hommes uniquement']]);
                            champ_formulaire('lunettes', 'Port de lunettes', $valsRestr['lunettes'], ['options' => ['' => 'Indifférent', 'OUI' => 'Lunettes ou lentilles requises', 'NON' => 'Sans lunettes']]);
                            ?>
                        </div>
                        <div class="div-5">
                            <span class="text-wrapper-5" id="titre-langues">Langues exigées (aucune coche = indifférent)</span>
                            <div class="cases" role="group" aria-labelledby="titre-langues">
                                <?php foreach ($langues as $l): ?>
                                <label><input type="checkbox" name="langues[]" value="<?= e($l['id_langue']) ?>"<?= in_array((string) $l['id_langue'], $languesCochees, true) ? ' checked' : '' ?>><?= e($l['libelle_langue']) ?></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php champ_formulaire('consentement', 'Consentement', $valsRestr['consentement'], ['options' => ['OUI' => 'Consentement requis', 'NON' => 'Consentement non requis']]); ?>
                        <div class="div">
                            <button type="submit" class="div-wrapper-3 bouton-submit"><span class="text-wrapper-2">Enregistrer les restrictions</span></button>
                        </div>
                    </form>
                </div>

                <div class="div-2">
                    <!--Ressources-->
                    <div class="div-3" id="ressources">
                        <div class="text-wrapper-3">Ressources associées</div>
                        <div class="text-wrapper-4">Protocole expérimental, questionnaires, fiches de consentement, autres documents administratifs.</div>
                        <div id="liste-ressources">
                            <?php foreach ($ressources as $r): ?>
                            <div class="div-6">
                                <div class="texte">
                                    <div class="text-wrapper-7"><?= e($r['nom']) ?></div>
                                    <p class="text-wrapper-4"><?= e($r['desc']) ?></p>
                                </div>
                                <div class="actions">
                                    <a href="<?= e($r['url']) ?>" class="div-wrapper-2 petit" target="_blank" rel="noopener"><div class="text-wrapper-2">Ouvrir</div></a>
                                    <button type="button" class="div-wrapper-3 bouton-submit btn-suppr-ressource petit" data-id="<?= e($r['id']) ?>">
                                        <span class="text-wrapper-2">Supprimer</span>
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (!$ressources): ?>
                        <div class="text-wrapper-4" id="aucune-ressource">Aucune ressource associée pour le moment.</div>
                        <?php endif; ?>
                        <p id="erreur-ressource" class="text-wrapper-4 message-erreur" role="alert" hidden></p>
                        <?php champ_formulaire('type_ressource', 'Type du document à ajouter', 'protocole', ['options' => DOCUMENT_TYPES, 'id' => 'type-ressource']); ?>
                        <button type="button" id="btn-ajout-ressource" class="div-wrapper-3 bouton-submit">
                            <span class="text-wrapper-2">Ajouter une ressource</span>
                        </button>
                        <input type="file" id="fichier-ressource" hidden accept="<?= e('.' . implode(',.', RESSOURCES_EXT)) ?>">
                    </div>

                    <!--Archivage et suppression-->
                    <div class="div-3 zone-danger" id="archivage">
                        <div class="text-wrapper-3">Archivage et suppression</div>
                        <div class="text-wrapper-4">Archiver masque l’expérimentation de la liste active sans rien perdre. Supprimer efface définitivement l’expérimentation, ses créneaux, ses inscriptions, ses messages et ses documents.</div>
                        <div class="div">
                            <?php
                            bouton_action($archivee ? 'Restaurer l’expérimentation' : 'Archiver l’expérimentation', ['action' => $archivee ? 'desarchiver' : 'archiver'], 'div-wrapper-2', null, $urlPage);
                            bouton_action('Supprimer définitivement', ['action' => 'supprimer'], 'div-wrapper-3',
                                'Supprimer définitivement « ' . $exp['titre_exp'] . ' » avec ses créneaux, inscriptions et documents ? Cette action est irréversible.', $urlPage);
                            ?>
                        </div>
                    </div>
                </div>
            </div>
<?php
page_fin(<<<'JS'
        (function () {
            var btn = document.getElementById('btn-ajout-ressource');
            var input = document.getElementById('fichier-ressource');
            var type = document.getElementById('type-ressource');
            var liste = document.getElementById('liste-ressources');
            var erreur = document.getElementById('erreur-ressource');
            if (!btn || !input || !liste) { return; }

            function creerLigne(d) {
                var ligne = document.createElement('div');
                ligne.className = 'div-6';

                var texte = document.createElement('div');
                texte.className = 'texte';
                var nom = document.createElement('div');
                nom.className = 'text-wrapper-7';
                nom.textContent = d.nom;
                var desc = document.createElement('p');
                desc.className = 'text-wrapper-4';
                desc.textContent = d.desc;
                texte.appendChild(nom);
                texte.appendChild(desc);

                var actions = document.createElement('div');
                actions.className = 'actions';
                var lien = document.createElement('a');
                lien.className = 'div-wrapper-2 petit';
                lien.href = d.url;
                lien.target = '_blank';
                lien.rel = 'noopener';
                var lbl = document.createElement('div');
                lbl.className = 'text-wrapper-2';
                lbl.textContent = 'Ouvrir';
                lien.appendChild(lbl);
                actions.appendChild(lien);
                if (d.id) {
                    var sup = document.createElement('button');
                    sup.type = 'button';
                    sup.className = 'div-wrapper-3 bouton-submit btn-suppr-ressource petit';
                    sup.setAttribute('data-id', d.id);
                    var supLbl = document.createElement('span');
                    supLbl.className = 'text-wrapper-2';
                    supLbl.textContent = 'Supprimer';
                    sup.appendChild(supLbl);
                    actions.appendChild(sup);
                }

                ligne.appendChild(texte);
                ligne.appendChild(actions);
                return ligne;
            }

            function reponse(r) {
                return r.json().catch(function () {
                    return { ok: false, erreur: 'Réponse inattendue du serveur.' };
                });
            }

            btn.addEventListener('click', function () { input.click(); });

            // Suppression
            liste.addEventListener('click', function (ev) {
                var bouton = ev.target.closest('.btn-suppr-ressource');
                if (!bouton) { return; }
                var ligne = bouton.closest('.div-6');
                var nom = ligne.querySelector('.text-wrapper-7').textContent;
                if (!window.confirm('Supprimer définitivement « ' + nom + ' » ?')) { return; }

                erreur.hidden = true;
                bouton.disabled = true;
                var fd = new FormData();
                fd.append('action', 'suppr_ressource');
                fd.append('id', bouton.getAttribute('data-id'));

                fetch(window.location.href, { method: 'POST', body: fd })
                    .then(reponse)
                    .then(function (d) {
                        if (!d.ok) { throw new Error(d.erreur || 'Échec de la suppression.'); }
                        ligne.remove();
                    })
                    .catch(function (e) {
                        erreur.textContent = e.message;
                        erreur.hidden = false;
                        bouton.disabled = false;
                    });
            });

            // Ajout
            input.addEventListener('change', function () {
                var fichier = input.files[0];
                if (!fichier) { return; }
                erreur.hidden = true;
                btn.disabled = true;

                var fd = new FormData();
                fd.append('action', 'ajout_ressource');
                fd.append('type', type ? type.value : '');
                fd.append('ressource', fichier);

                fetch(window.location.href, { method: 'POST', body: fd })
                    .then(reponse)
                    .then(function (d) {
                        if (!d.ok) { throw new Error(d.erreur || 'Échec de l’envoi.'); }
                        liste.appendChild(creerLigne(d));
                        var vide = document.getElementById('aucune-ressource');
                        if (vide) { vide.remove(); }
                    })
                    .catch(function (e) {
                        erreur.textContent = e.message;
                        erreur.hidden = false;
                    })
                    .then(function () {
                        btn.disabled = false;
                        input.value = '';
                    });
            });
        })();
JS);
