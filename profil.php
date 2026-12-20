<?php
declare(strict_types=1);

require_once __DIR__ . '/commun.php';

$utilisateur = utilisateur_courant();
$equipes = [];
$experimentations = [];
$erreur = null;
try {
    $equipes = db()->prepare(
        'SELECT eq.id_equipe, eq.nom_equipe, lab.nom_labo, lab.sigle_labo
         FROM composer_ c
         JOIN equipe eq ON eq.id_equipe = c.id_equipe
         LEFT JOIN laboratoire_ lab ON lab.id_labo = eq.id_labo
         WHERE c.id_utilisateur = ? ORDER BY eq.id_equipe'
    );
    $equipes->execute([USER_ID_COURANT]);
    $equipes = $equipes->fetchAll();
    $experimentations = experimentations_chargees(USER_ID_COURANT);
} catch (Throwable $ex) {
    $erreur = DEBUG ? 'Base de données : ' . $ex->getMessage() : 'Impossible de charger le profil.';
}

// Expérimentations par équipe et par statut
$parEquipe = [];
$actives = 0;
$archivees = 0;
foreach ($experimentations as $x) {
    $x['statut_exp'] === 'archivee' ? $archivees++ : $actives++;
    $parEquipe[(string) $x['id_equipe']][] = $x;
}

page_debut('Mon profil', 'Mon profil');
?>
            <div class="en-tete">
                <div class="titre-et-statut">
                    <div class="titre">Mon profil</div>
                    <?php if ($utilisateur): ?>
                    <div class="div-wrapper"><div class="text-wrapper"><?= e(ucfirst((string) $utilisateur['role_utilisateur'])) ?></div></div>
                    <?php endif; ?>
                </div>
                <p class="informations">La modification du profil et du mot de passe est gérée par le système de connexion.</p>
            </div>

            <?php if ($erreur): ?>
            <div class="div-6"><div class="texte"><div class="text-wrapper-7 message-erreur"><?= e($erreur) ?></div></div></div>
            <?php endif; ?>

            <div class="colonnes">
                <div class="div-2">
                    <div class="div-3">
                        <div class="text-wrapper-3">Informations personnelles</div>
                        <?php if ($utilisateur): ?>
                        <div class="div-5"><span class="text-wrapper-5">Nom</span><div class="valeur"><span class="text-wrapper-6"><?= e(trim($utilisateur['prenom_utilisateur'] . ' ' . $utilisateur['nom_utilisateur'])) ?></span></div></div>
                        <div class="div-5"><span class="text-wrapper-5">Adresse e-mail</span><div class="valeur"><span class="text-wrapper-6"><?= e((string) $utilisateur['email_utilisateur']) ?></span></div></div>
                        <div class="ligne-de-champs">
                            <div class="div-5"><span class="text-wrapper-5">Compte créé le</span><div class="valeur"><span class="text-wrapper-6"><?= e(date_fr($utilisateur['date_creation_compte'])) ?></span></div></div>
                            <div class="div-5"><span class="text-wrapper-5">Compte actif</span><div class="valeur"><span class="text-wrapper-6"><?= e($utilisateur['compte_actif'] === 'OUI' ? 'Oui' : 'Non') ?></span></div></div>
                        </div>
                        <?php else: ?>
                        <div class="text-wrapper-4">Utilisateur introuvable.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="div-2">
                    <div class="div-3">
                        <div class="text-wrapper-3">Mes équipes</div>
                        <?php if (!$equipes): ?>
                        <div class="text-wrapper-4">Vous n’appartenez à aucune équipe pour le moment.</div>
                        <?php endif; ?>
                        <?php foreach ($equipes as $eq): $liste = $parEquipe[$eq['id_equipe']] ?? []; ?>
                        <div class="div-6">
                            <div class="texte">
                                <div class="text-wrapper-7"><?= e($eq['nom_equipe']) ?></div>
                                <div class="text-wrapper-4"><?= e((string) $eq['nom_labo']) ?><?= ($eq['sigle_labo'] ?? '') !== '' ? ' (' . e($eq['sigle_labo']) . ')' : '' ?></div>
                                <div class="text-wrapper-4"><?= count($liste) ?> expérimentation<?= count($liste) > 1 ? 's' : '' ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="div-3">
                        <div class="text-wrapper-3">Mes expérimentations</div>
                        <div class="text-wrapper-4"><?= $actives ?> active<?= $actives > 1 ? 's' : '' ?> · <?= $archivees ?> archivée<?= $archivees > 1 ? 's' : '' ?></div>
                        <div class="div">
                            <?php
                            bouton_lien('Voir mes expérimentations', 'experimentations.php', 'div-wrapper-2');
                            bouton_lien('Notifications', 'notifications.php', 'div-wrapper-2');
                            ?>
                        </div>
                    </div>
                </div>
            </div>
<?php page_fin();
