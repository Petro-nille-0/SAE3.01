<?php
declare(strict_types=1);

page_debut('Expérimentations', 'Liste');
?>
            <div class="en-tete">
                <div class="titre-et-statut">
                    <div class="titre">Expérimentations</div>
                </div>
                <p class="informations"><?= count($actives) ?> en cours de gestion · <?= count($archivees) ?> archivée<?= count($archivees) > 1 ? 's' : '' ?></p>
                <div class="div">
                    <a href="#nouvelle" class="div-wrapper-3"><div class="text-wrapper-2">Nouvelle expérimentation</div></a>
                </div>
            </div>

            <div class="colonnes">
                <!--Liste-->
                <div class="div-2 colonne-large">
                    <div class="div-3">
                        <div class="text-wrapper-3"><?= $afficheArchives ? 'Expérimentations archivées' : 'Mes expérimentations' ?></div>
                        <div class="filtres">
                            <a class="filtre<?= $afficheArchives ? '' : ' filtre-actif' ?>" href="experimentations.php">Actives (<?= count($actives) ?>)</a>
                            <a class="filtre<?= $afficheArchives ? ' filtre-actif' : '' ?>" href="experimentations.php?archives=1">Archivées (<?= count($archivees) ?>)</a>
                        </div>

                        <?php if ($erreurListe): ?>
                        <div class="text-wrapper-4 message-erreur" role="alert"><?= e($erreurListe) ?></div>
                        <?php elseif (!$affichees): ?>
                        <div class="text-wrapper-4"><?= $afficheArchives ? 'Aucune expérimentation archivée.' : 'Aucune expérimentation pour le moment. Créez la première avec le formulaire.' ?></div>
                        <?php endif; ?>

                        <?php foreach ($affichees as $x):
                            $dates = '';
                            if (!empty($x['date_debut_exp']) && !empty($x['date_fin_exp'])) {
                                $dates = 'du ' . date_fr($x['date_debut_exp']) . ' au ' . date_fr($x['date_fin_exp']);
                            } elseif (!empty($x['date_debut_exp'])) {
                                $dates = 'à partir du ' . date_fr($x['date_debut_exp']);
                            } elseif (!empty($x['date_fin_exp'])) {
                                $dates = 'jusqu’au ' . date_fr($x['date_fin_exp']);
                            }
                            $info = implode(' · ', array_filter([$dates, (string) ($x['nom_equipe'] ?? ''), (string) ($x['nom_modele'] ?? '')]));
                            $id = (string) $x['id_exp'];
                            $archivee = $x['statut_exp'] === 'archivee';
                            $cpt = $compteurs[$id] ?? ['creneaux' => 0, 'en_attente' => 0];
                        ?>
                        <div class="div-6<?= $archivee ? ' inactif' : '' ?>">
                            <div class="texte">
                                <div class="text-wrapper-7"><?= e($x['titre_exp']) ?></div>
                                <div class="detail">
                                    <?= badge(libelle_statut($x['statut_exp']), $archivee ? 'info' : '') ?>
                                    <?= badge($cpt['creneaux'] . ' créneau' . ($cpt['creneaux'] > 1 ? 'x' : ''), 'info') ?>
                                    <?= $cpt['en_attente'] > 0 ? badge($cpt['en_attente'] . ' inscription' . ($cpt['en_attente'] > 1 ? 's' : '') . ' en attente', 'attente') : '' ?>
                                </div>
                                <?php if ($info !== ''): ?>
                                <div class="text-wrapper-4"><?= e($info) ?></div>
                                <?php endif; ?>
                                <?php if (trim((string) ($x['description_exp'] ?? '')) !== ''): ?>
                                <div class="text-wrapper-4"><?= e($x['description_exp']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="actions">
                                <?php
                                bouton_lien('Ouvrir', lien_projet('projets_membre.php', $id));
                                bouton_lien('Paramètres', lien_projet('experimentation_membre.php', $id));
                                bouton_lien('Planning', lien_projet('planning.php', $id));
                                bouton_lien('Inscriptions' . ($cpt['en_attente'] > 0 ? ' (' . $cpt['en_attente'] . ')' : ''), lien_projet('inscriptions.php', $id));
                                bouton_action($archivee ? 'Restaurer' : 'Archiver', ['action' => $archivee ? 'desarchiver' : 'archiver', 'id' => $id], 'div-wrapper-2', null, $afficheArchives ? '?archives=1' : '');
                                bouton_action('Supprimer', ['action' => 'supprimer', 'id' => $id], 'div-wrapper-3',
                                    'Supprimer définitivement « ' . $x['titre_exp'] . ' » avec ses créneaux, inscriptions et documents ? Cette action est irréversible.',
                                    $afficheArchives ? '?archives=1' : '');
                                ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!--Création à partir d'un modèle-->
                <form class="div-2" id="nouvelle" method="post" action="experimentations.php#nouvelle">
                    <div class="div-3">
                        <div class="text-wrapper-3">Nouvelle expérimentation</div>
                        <div class="text-wrapper-4">Créée à partir d’un modèle : la durée et le nombre de sessions du modèle sont repris, vous pourrez les modifier ensuite. Les champs marqués d’une * sont obligatoires.</div>

                        <?php foreach ($erreurs as $erreur): ?>
                        <div class="text-wrapper-4 message-erreur" role="alert"><?= e($erreur) ?></div>
                        <?php endforeach; ?>

                        <input type="hidden" name="action" value="creer_exp">
                        <?php
                        champ_formulaire('titre', 'Titre', $saisie['titre'], ['requis' => true, 'max' => EXP_TITRE_MAX]);
                        champ_formulaire('description', 'Description', $saisie['description'], ['max' => EXP_DESC_MAX]);
                        $optModeles = ['' => '— Choisir un modèle —'];
                        foreach ($modeles as $m) {
                            $optModeles[$m['id_modele']] = $m['nom_modele'];
                        }
                        champ_formulaire('id_modele', 'Modèle', $saisie['id_modele'], ['requis' => true, 'options' => $optModeles]);
                        ?>
                        <div class="aide" id="info-modele" aria-live="polite"></div>
                        <?php
                        if ($equipes) {
                            $optEquipes = [];
                            foreach ($equipes as $eq) {
                                $optEquipes[$eq['id_equipe']] = $eq['nom_equipe'];
                            }
                            champ_formulaire('id_equipe', 'Équipe', $saisie['id_equipe'], ['requis' => true, 'options' => $optEquipes]);
                        }
                        ?>
                        <div class="ligne-de-champs">
                            <?php
                            champ_formulaire('date_debut', 'Date de début', $saisie['date_debut'], ['type' => 'date']);
                            champ_formulaire('date_fin', 'Date de fin', $saisie['date_fin'], ['type' => 'date']);
                            ?>
                        </div>
                        <div class="div">
                            <button type="submit" class="div-wrapper-3 bouton-submit"><span class="text-wrapper-2">Créer l’expérimentation</span></button>
                        </div>
                    </div>
                </form>
            </div>
<?php
page_fin('
        (function () {
            var infos = ' . json_encode($infosModeles, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';
            var select = document.getElementById("champ-id_modele");
            var zone = document.getElementById("info-modele");
            function maj() { zone.textContent = infos[select.value] || ""; }
            select.addEventListener("change", maj);
            maj();
        })();');
