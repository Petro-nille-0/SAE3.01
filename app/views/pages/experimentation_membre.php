<?php
declare(strict_types=1);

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
