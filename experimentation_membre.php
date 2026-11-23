<?php
declare(strict_types=1);

require __DIR__ . '/commun.php';

$exp = [
    'titre' => $projet['titre'],
    'statut' => 'En cours',
    'role' => 'Membre de l’équipe',
    'porteur' => '[User]',
    'laboratoire' => '[Laboratoire]',
    'cree_le' => 'xx/xx/xxxx',
    'modifie_le' => 'xx/xx/xxxx',
];

$parametres = [
    'pleine' => [
        'Titre' => 'Expérience 1',
        'Description' => '[Description de l’expérimentation]',
    ],
    'lignes' => [
        ['Date de début' => '12/01/2027', 'Date de fin' => '26/02/2027'],
        ['Durée d’une session' => '45 min', 'Nombre de sessions' => '2'],
        ['Rétribution' => 'Oui', 'Type de rétribution' => 'Bon d’achat'],
        ['Inscription' => 'Avec validation du responsable', 'Participants maximum' => '24'],
    ],
];

$restrictions = [
    ['Âge' => '18 – 35 ans', 'Genre' => 'Tous'],
    ['Langue' => 'Français', 'Port de lunettes' => 'Non requis'],
    ['Consentement' => 'Obligatoire avant inscription', 'Autres critères' => '[Aucun]'],
];

// Réception du formulaire : les valeurs saisies remplacent celles affichées.
// TODO : enregistrer en base de données (PDO) avant d'afficher.
$enregistre = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['champs']) && is_array($_POST['champs'])) {
    $recu = $_POST['champs'];
    $maj = function (array $tableau, string $section) use ($recu): array {
        foreach ($tableau as $label => $valeur) {
            if (isset($recu[$section][$label]) && is_string($recu[$section][$label])) {
                $tableau[$label] = trim($recu[$section][$label]);
            }
        }
        return $tableau;
    };
    $parametres['pleine'] = $maj($parametres['pleine'], 'pleine');
    foreach ($parametres['lignes'] as $k => $ligne) {
        $parametres['lignes'][$k] = $maj($ligne, 'lignes');
    }
    foreach ($restrictions as $k => $ligne) {
        $restrictions[$k] = $maj($ligne, 'restrictions');
    }
    $enregistre = true;
}

$ressources = [
    ['nom' => 'Protocole_experimental.pdf', 'desc' => 'Protocole expérimental · ajouté le xx/xx/xxxx', 'url' => '#'],
    ['nom' => 'Questionnaire_1', 'desc' => 'Questionnaire · lien externe (LimeSurvey)', 'url' => '#'],
    ['nom' => 'Fiche_de_consentement.pdf', 'desc' => 'Fiche de consentement · ajoutée le xx/xx/xxxx', 'url' => '#'],
];

foreach (ressources_chargees() as $r) {
    $ressources[] = ressource_vers_ligne($r);
}

$stats = [
    'inscrits' => 18,
    'places' => 24,
    'taux' => 75,
    'incidents' => 1,
    'sessions_faites' => 12,
    'sessions_total' => 24,
];

$pctSessions = $stats['sessions_total'] > 0 ? (int) round($stats['sessions_faites'] / $stats['sessions_total'] * 100) : 0;

$creneaux = [
    ['date' => 'lun. 12/01/2027 · 10h00 – 10h45', 'detail' => 'Salle [B12] · 4 / 6 places · Statut : confirmé'],
    ['date' => 'mar. 13/01/2027 · 14h00 – 14h45', 'detail' => 'Salle [B12] · 2 / 6 places · Statut : confirmé'],
    ['date' => 'mer. 14/01/2027 · 09h00 – 09h45', 'detail' => 'Aucune salle · 0 / 6 places · Statut : à valider par le gestionnaire'],
];

$retributions = ['attribuees' => 12, 'en_attente' => 5, 'type' => 'bon d’achat'];

$menu = [
    ['label' => 'Tableau de bord', 'img' => $img['dashboard'],     'url' => 'projets_membre.php', 'classe' => 'texte-2', 'groupe' => 'group-3'],
    ['label' => 'Mon profil',      'img' => $img['profil'],        'url' => '#', 'classe' => 'texte-3', 'groupe' => 'group-3'],
    ['label' => 'Notifications',   'img' => $img['notifications'], 'url' => '#', 'classe' => 'texte-3', 'groupe' => 'group-5'],
];

//Affiche un champ modifiable (input ou textarea) dans la boîte .valeur
function champ(string $section, string $label, string $valeur, bool $multiligne = false): void
{
    static $n = 0;
    $n++;
    $id = 'champ-' . $n;
    $name = 'champs[' . $section . '][' . $label . ']';

    echo '<div class="div-5">',
         '<label class="text-wrapper-5" for="', e($id), '">', e($label), '</label>',
         '<div class="valeur">';
    if ($multiligne) {
        echo '<textarea class="text-wrapper-6" id="', e($id), '" name="', e($name), '" rows="3">', e($valeur), '</textarea>';
    } else {
        echo '<input class="text-wrapper-6" type="text" id="', e($id), '" name="', e($name), '" value="', e($valeur), '">';
    }
    echo '</div></div>';
}

//Affiche une ligne de deux champs (libellé => valeur).
function ligne_champs(array $champs, string $section): void
{
    echo '<div class="ligne-de-champs">';
    foreach ($champs as $label => $valeur) {
        champ($section, (string) $label, (string) $valeur);
    }
    echo '</div>';
}

//Affiche un bouton (classe : div-wrapper-2 = bleu, div-wrapper-3 = orange).
function bouton(string $texte, string $classe = 'div-wrapper-2', string $url = '#', bool $nouvelOnglet = false): void
{
    echo '<a href="', e($url), '" class="', e($classe), '"',
         $nouvelOnglet ? ' target="_blank" rel="noopener"' : '', '>',
         '<div class="text-wrapper-2">', e($texte), '</div></a>';
}

// --- Réception d'un fichier (requête AJAX du bouton « Ajouter une ressource ») ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Fichier plus gros que post_max_size : PHP vide $_POST et $_FILES
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        repondre_json(['ok' => false, 'erreur' => 'Fichier trop volumineux pour la configuration du serveur.'], 413);
    }

    if (($_POST['action'] ?? '') === 'ajout_ressource') {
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

        // Nom stocké : préfixe aléatoire + nom nettoyé (évite écrasements et caractères dangereux)
        $base = preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($nomOrigine, PATHINFO_FILENAME));
        $base = trim(substr((string) $base, 0, 60), '._');
        $stocke = bin2hex(random_bytes(6)) . '_' . ($base !== '' ? $base : 'fichier') . '.' . $ext;

        if (!move_uploaded_file($f['tmp_name'], RESSOURCES_DIR . '/' . $stocke)) {
            repondre_json(['ok' => false, 'erreur' => 'Impossible d’enregistrer le fichier.'], 500);
        }

        $entree = [
            'nom'    => $nomOrigine,
            'stocke' => $stocke,
            'desc'   => 'Fichier ' . strtoupper($ext) . ' · ajouté le ' . date('d/m/Y'),
        ];
        $liste = ressources_chargees();
        $liste[] = $entree;
        file_put_contents(
            RESSOURCES_JSON,
            json_encode($liste, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
            LOCK_EX
        );

        repondre_json(['ok' => true] + ressource_vers_ligne($entree));
    }

    if (($_POST['action'] ?? '') === 'suppr_ressource') {
        $id = (string) ($_POST['id'] ?? '');
        $liste = ressources_chargees();
        // On ne supprime que ce qui figure dans la liste enregistrée (aucun chemin fourni par l'utilisateur n'est utilisé)
        $reste = array_values(array_filter($liste, fn($r) => ($r['stocke'] ?? '') !== $id));
        if ($id === '' || count($reste) === count($liste)) {
            repondre_json(['ok' => false, 'erreur' => 'Ressource introuvable.'], 404);
        }

        $chemin = RESSOURCES_DIR . '/' . basename($id);
        if (is_file($chemin) && !unlink($chemin)) {
            repondre_json(['ok' => false, 'erreur' => 'Impossible de supprimer le fichier.'], 500);
        }
        file_put_contents(
            RESSOURCES_JSON,
            json_encode($reste, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
            LOCK_EX
        );

        repondre_json(['ok' => true]);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta charset="utf-8" />
    <title><?= e($exp['titre']) ?> – Expérimentations</title>
    <link rel="stylesheet" href="globals.css?v=<?= (int) @filemtime(__DIR__ . '/globals.css') ?>">
    <link rel="stylesheet" href="styleguide.css?v=<?= (int) @filemtime(__DIR__ . '/styleguide.css') ?>">
    <link rel="stylesheet" href="style_experimentation.css?v=<?= (int) @filemtime(__DIR__ . '/style_experimentation.css') ?>">
    <link rel="stylesheet" href="navigation.css?v=<?= (int) @filemtime(__DIR__ . '/navigation.css') ?>">
</head>

<body data-collection-1-mode="<?= e($theme) ?>">
    <div class="page-exprimentation">
        <div class="rectangle"></div>
        <a class="nav-lien" href="?theme=<?= e($themeAutre) ?>" title="Changer de thème"><img class="clair-sombre" src="<?= e($img['theme']) ?>" alt="mode clair/sombre"/></a>
        <div class="arborescence"><a class="nav-lien" href="projets_membre.php">Expérimentations</a>  ›  <?= e($exp['titre']) ?></div>

        <div class="contenu">
            <div class="en-tete">
                <div class="titre-et-statut">
                    <div class="titre"><?= e($exp['titre']) ?></div>
                    <div class="div-wrapper">
                        <div class="text-wrapper">Statut : <?= e($exp['statut']) ?></div>
                    </div>
                    <div class="div-wrapper">
                        <p class="text-wrapper">Rôle : <?= e($exp['role']) ?></p>
                    </div>
                </div>
                <p class="informations">Porteur de projet : <?= e($exp['porteur']) ?>   ·   Laboratoire :
                    <?= e($exp['laboratoire']) ?>   ·   Votre rôle : <?= e($exp['role']) ?>   ·  
                    Créée le <?= e($exp['cree_le']) ?>   ·   Modifiée le <?= e($exp['modifie_le']) ?></p>
                <div class="div">
                    <?php bouton('Contacter le porteur de projet'); ?>
                </div>
            </div>

            <div class="colonnes">
                <!-- Colonne gauche -->
                <form class="div-2" method="post" action="">
                    <div class="div-3">
                        <div class="text-wrapper-3">Paramètres de l’expérimentation</div>
                        <p class="text-wrapper-4">Modifiez les champs ci-dessous puis cliquez sur « Enregistrer ».</p>
                        <?php foreach ($parametres['pleine'] as $label => $valeur) { champ('pleine', (string) $label, (string) $valeur, $label === 'Description'); } ?>
                        <?php foreach ($parametres['lignes'] as $ligne) { ligne_champs($ligne, 'lignes'); } ?>
                    </div>

                    <div class="div-3">
                        <div class="text-wrapper-3">Restrictions de participation</div>
                        <p class="text-wrapper-4">Modifiez les champs ci-dessous puis cliquez sur « Enregistrer ».</p>
                        <?php foreach ($restrictions as $ligne) { ligne_champs($ligne, 'restrictions'); } ?>
                    </div>

                    <div class="div-3" id="ressources">
                        <div class="text-wrapper-3">Ressources associées</div>
                        <div id="liste-ressources">
                            <?php foreach ($ressources as $r): ?>
                            <div class="div-6">
                                <div class="texte">
                                    <div class="text-wrapper-7"><?= e($r['nom']) ?></div>
                                    <p class="text-wrapper-4"><?= e($r['desc']) ?></p>
                                </div>
                                <div class="actions">
                                    <?php bouton('Ouvrir', 'div-wrapper-2', $r['url'], $r['url'] !== '#'); ?>
                                    <?php if (!empty($r['id'])): ?>
                                    <button type="button" class="div-wrapper-3 bouton-submit btn-suppr-ressource"
                                            data-id="<?= e($r['id']) ?>">
                                        <span class="text-wrapper-2">Supprimer</span>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <p id="erreur-ressource" class="text-wrapper-4 message-erreur" role="alert" hidden></p>
                        <button type="button" id="btn-ajout-ressource" class="div-wrapper-3 bouton-submit">
                            <span class="text-wrapper-2">Ajouter une ressource</span>
                        </button>
                        <input type="file" id="fichier-ressource" hidden
                               accept="<?= e('.' . implode(',.', RESSOURCES_EXT)) ?>">
                    </div>

                    <?php if ($enregistre): ?>
                    <p class="message-ok" role="status">Modifications reçues.</p>
                    <?php endif; ?>
                    <button type="submit" class="div-wrapper-3 bouton-submit">
                        <span class="text-wrapper-2">Enregistrer</span>
                    </button>
                </form>

                <!-- Colonne droite -->
                <div class="div-2">
                    <div class="div-3">
                        <div class="text-wrapper-3">Suivi et statistiques</div>
                        <div class="indicateurs">
                            <div class="div-7">
                                <div class="text-wrapper-8"><?= (int) $stats['inscrits'] ?> / <?= (int) $stats['places'] ?></div>
                                <div class="text-wrapper-4">Inscrits</div>
                            </div>
                            <div class="div-7">
                                <div class="text-wrapper-8"><?= (int) $stats['taux'] ?> %</div>
                                <div class="text-wrapper-4">Taux de participation</div>
                            </div>
                            <div class="div-7">
                                <div class="text-wrapper-8"><?= (int) $stats['incidents'] ?></div>
                                <div class="text-wrapper-4"><?= $stats['incidents'] > 1 ? 'Incidents signalés' : 'Incident signalé' ?></div>
                            </div>
                        </div>
                        <p class="sessions-r-alis-es">Sessions réalisées : <?= (int) $stats['sessions_faites'] ?> / <?= (int) $stats['sessions_total'] ?> (<?= $pctSessions ?> %)</p>
                        <div class="barre-de-progression">
                            <div class="progression" style="width: <?= $pctSessions ?>%"></div>
                        </div>
                        <div class="div">
                            <?php bouton('Signaler un incident'); ?>
                            <?php bouton('Voir toutes les statistiques', 'div-wrapper-3'); ?>
                        </div>
                    </div>

                    <div class="div-3">
                        <div class="text-wrapper-3">Planning des créneaux</div>
                        <?php foreach ($creneaux as $c): ?>
                        <div class="div-6">
                            <div class="texte">
                                <p class="text-wrapper-7"><?= e($c['date']) ?></p>
                                <p class="text-wrapper-4"><?= e($c['detail']) ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <div class="div">
                            <?php bouton('Ouvrir le calendrier', 'div-wrapper-2', 'projets_membre.php'); ?>
                        </div>
                    </div>

                    <div class="div-3">
                        <div class="text-wrapper-3">Communication et rétributions</div>
                        <div class="div-6">
                            <div class="texte">
                                <div class="text-wrapper-7">Messages aux participants</div>
                                <p class="text-wrapper-4">Messages envoyés par le porteur de projet</p>
                            </div>
                            <div class="actions">
                                <?php bouton('Consulter l’historique', 'div-wrapper-3'); ?>
                            </div>
                        </div>
                        <div class="div-6">
                            <div class="texte">
                                <p class="text-wrapper-7">Rétributions : <?= (int) $retributions['attribuees'] ?> attribuées · <?= (int) $retributions['en_attente'] ?> en attente</p>
                                <p class="text-wrapper-4">Suivi des attributions (<?= e($retributions['type']) ?>)</p>
                            </div>
                            <div class="actions">
                                <?php bouton('Voir le détail'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barre latérale -->
        <div class="group">
            <div class="text-wrapper-9">UMLAB</div>
            <img class="logoLeMans" src="<?= e($img['logo']) ?>" alt="Logo" />
        </div>
        <div class="group-2">
            <?php foreach ($menu as $item): ?>
            <div class="<?= e($item['groupe']) ?>">
                <?php if ($item['groupe'] === 'group-5'): ?>
                <div class="line-wrapper">
                    <div class="<?= e($item['classe']) ?>"><a class="nav-lien" href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a></div>
                </div>
                <?php else: ?>
                <div class="group-4">
                    <div class="<?= e($item['classe']) ?>"><a class="nav-lien" href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a></div>
                </div>
                <?php endif; ?>
                <img class="img" src="<?= e($item['img']) ?>" alt="" />
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <script>
    (function () {
        var btn = document.getElementById('btn-ajout-ressource');
        var input = document.getElementById('fichier-ressource');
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
            lien.className = 'div-wrapper-2';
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
                sup.className = 'div-wrapper-3 bouton-submit btn-suppr-ressource';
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

        btn.addEventListener('click', function () { input.click(); });

        // Suppression (délégation : fonctionne aussi pour les lignes ajoutées dynamiquement)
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
                .then(function (r) {
                    return r.json().catch(function () {
                        return { ok: false, erreur: 'Réponse inattendue du serveur.' };
                    });
                })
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

        input.addEventListener('change', function () {
            var fichier = input.files[0];
            if (!fichier) { return; }
            erreur.hidden = true;
            btn.disabled = true;

            var fd = new FormData();
            fd.append('action', 'ajout_ressource');
            fd.append('ressource', fichier);

            fetch(window.location.href, { method: 'POST', body: fd })
                .then(function (r) {
                    return r.json().catch(function () {
                        return { ok: false, erreur: 'Réponse inattendue du serveur.' };
                    });
                })
                .then(function (d) {
                    if (!d.ok) { throw new Error(d.erreur || 'Échec de l’envoi.'); }
                    liste.appendChild(creerLigne(d));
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
    </script>
</body>

</html>