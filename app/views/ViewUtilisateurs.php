      <nav class="fil" aria-label="Fil d’Ariane">
        <a href="<?= h(url('tableau-de-bord')) ?>">Tableau de bord</a><span aria-hidden="true">›</span><strong aria-current="page">Utilisateurs</strong>
      </nav>

      <?= partial('ViewBoutonTheme', compact('themeAutre')) ?>

      <a class="retour" href="<?= h(url('tableau-de-bord')) ?>">Retour</a>

      <div class="titre">
        <h1>Utilisateurs</h1>
        <p class="sous-titre">Gérer les comptes et les rôles</p>
      </div>

      <?= flash_afficher() ?>

      <section class="liste-utilisateurs">
        <form class="filtres" method="get" action="">
          <input type="hidden" name="page" value="utilisateurs">
          <input class="champ recherche" type="search" name="q" value="<?= h($q) ?>" placeholder="Rechercher un nom, un courriel…" aria-label="Rechercher un utilisateur">
          <select class="champ filtre-role" name="role" aria-label="Filtrer par rôle" onchange="this.form.submit()">
            <option value="">Rôle : Tous</option>
            <?php foreach ($roles as $cle => $lib): ?>
              <option value="<?= h((string) $cle) ?>"<?= $fRole === (string) $cle ? ' selected' : '' ?>><?= h($lib) ?></option>
            <?php endforeach; ?>
          </select>
          <select class="champ filtre-statut" name="statut" aria-label="Filtrer par statut" onchange="this.form.submit()">
            <option value="">Statut : Tous</option>
            <option value="actif"<?= $fStatut === 'actif' ? ' selected' : '' ?>>Actif</option>
            <option value="inactif"<?= $fStatut === 'inactif' ? ' selected' : '' ?>>Inactif</option>
          </select>
          <button class="bouton bouton-plein" type="button" data-ouvrir="dlg-creer">Créer un compte</button>
        </form>

        <div class="tableau-wrap">
          <table class="tableau" id="tableau">
            <thead>
              <tr>
                <th scope="col">Utilisateur</th>
                <th scope="col">Rôle</th>
                <th scope="col">Statut</th>
                <th scope="col">Créé le</th>
                <th scope="col">Actions</th>
              </tr>
            </thead>
            <tbody>
            <?php if (!$utilisateurs): ?>
              <tr><td colspan="5">Aucun utilisateur ne correspond à la recherche.</td></tr>
            <?php endif; ?>
            <?php foreach ($utilisateurs as $u):
                $estSel   = $sel !== null && $u['id_utilisateur'] === $sel['id_utilisateur'];
                $protege  = $u['id_utilisateur'] === $moi || Utilisateur::estAdmin($u);
                $nomComplet = trim($u['prenom_utilisateur'] . ' ' . $u['nom_utilisateur']);
            ?>
              <tr<?= $estSel ? ' class="selectionnee"' : '' ?> data-href="<?= h(url_courante(['id' => $u['id_utilisateur']])) ?>">
                <th scope="row"><span class="nom"><?= h($nomComplet) ?></span><span class="mail"><?= h($u['email_utilisateur']) ?></span></th>
                <td><?= h(libelle_role($u['role_utilisateur'])) ?></td>
                <td><span class="statut"><span class="pastille<?= est_actif($u['compte_actif']) ? '' : ' inactif' ?>"></span><?= est_actif($u['compte_actif']) ? 'Actif' : 'Inactif' ?></span></td>
                <td><?= h(date_fr($u['date_creation_compte'])) ?></td>
                <td><div class="actions">
                  <a class="bouton-mini" href="<?= h(url_courante(['id' => $u['id_utilisateur']])) ?>">Modifier</a>
                  <button class="bouton-mini" type="button" data-suppr="<?= h($u['id_utilisateur']) ?>" data-nom="<?= h($nomComplet) ?>"<?= $protege ? ' disabled' : '' ?>>Supprimer</button>
                </div></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="pagination">
          <p><?php if ($total > 0): ?>Affichage <?= ($page - 1) * Utilisateur::PAR_PAGE + 1 ?>–<?= min($page * Utilisateur::PAR_PAGE, $total) ?> sur <?= $total ?> compte<?= $total > 1 ? 's' : '' ?><?php else: ?>Aucun compte<?php endif; ?></p>
          <div class="pages">
            <?php if ($page > 1): ?><a class="bouton-page" href="<?= h(url_courante(['p' => $page - 1])) ?>">Précédent</a><?php endif; ?>
            <?php for ($i = max(1, $page - 2); $i <= min($nbPages, $page + 2); $i++): ?>
              <a class="bouton-page<?= $i === $page ? ' actif' : '' ?>" href="<?= h(url_courante(['p' => $i])) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $nbPages): ?><a class="bouton-page" href="<?= h(url_courante(['p' => $page + 1])) ?>">Suivant</a><?php endif; ?>
          </div>
        </div>
      </section>

      <aside class="detail" aria-label="Détail de l’utilisateur">
      <?php if ($sel === null): ?>
        <h2>Aucun utilisateur</h2>
      <?php else:
          $selSoi = $sel['id_utilisateur'] === $moi;
          $selProtege = $selSoi || Utilisateur::estAdmin($sel);
          $selNom = trim($sel['prenom_utilisateur'] . ' ' . $sel['nom_utilisateur']);
        $fige = $selSoi || est_anonymise($sel['email_utilisateur']);
      ?>
        <h2><?= h($selNom) ?></h2>
        <p class="detail-mail"><?= h($sel['email_utilisateur']) ?></p>

        <form class="detail-contenu" method="post" action="">
          <?= csrf_champ() ?>
          <input type="hidden" name="action" value="modifier">
          <input type="hidden" name="id" value="<?= h($sel['id_utilisateur']) ?>">

          <div class="champ-groupe">
            <label for="d-prenom">Prénom</label>
            <input class="champ" id="d-prenom" name="prenom" type="text" maxlength="50" required value="<?= h($sel['prenom_utilisateur']) ?>"<?= $selSoi ? ' disabled' : '' ?>>
          </div>
          <div class="champ-groupe">
            <label for="d-nom">Nom</label>
            <input class="champ" id="d-nom" name="nom" type="text" maxlength="50" required value="<?= h($sel['nom_utilisateur']) ?>"<?= $selSoi ? ' disabled' : '' ?>>
          </div>
          <div class="champ-groupe">
            <label for="d-email">Courriel</label>
            <input class="champ" id="d-email" name="email" type="email" maxlength="50" required value="<?= h($sel['email_utilisateur']) ?>"<?= $selSoi ? ' disabled' : '' ?>>
          </div>

          <div class="champ-groupe">
            <label for="d-role">Rôle</label>
            <select class="champ" id="d-role" name="role"<?= $selSoi ? ' disabled' : '' ?>>
              <?php foreach ($roles as $cle => $lib): ?>
                <option value="<?= h((string) $cle) ?>"<?= strtolower((string) $cle) === strtolower((string) $sel['role_utilisateur']) ? ' selected' : '' ?>><?= h($lib) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="champ-groupe">
            <label for="d-statut">Statut du compte</label>
            <select class="champ" id="d-statut" name="actif"<?= $selSoi ? ' disabled' : '' ?>>
              <option value="1"<?= est_actif($sel['compte_actif']) ? ' selected' : '' ?>>Actif</option>
              <option value="0"<?= est_actif($sel['compte_actif']) ? '' : ' selected' ?>>Inactif</option>
            </select>
          </div>

          <div class="champ-groupe">
            <label for="d-naiss">Date de naissance</label>
            <input class="champ" id="d-naiss" name="date_naissance" type="date" min="1900-01-01" max="<?= date('Y-m-d') ?>" value="<?= h((string) $sel['date_naissance']) ?>"<?= $fige ? ' disabled' : '' ?>>
          </div>
          <div class="champ-groupe">
            <label for="d-genre">Genre</label>
            <select class="champ" id="d-genre" name="genre"<?= $fige ? ' disabled' : '' ?>>
              <option value="">Non renseigné</option>
              <?php foreach (Utilisateur::GENRES as $k => $lib): ?><option value="<?= $k ?>"<?= (string) $sel['genre'] === $k ? ' selected' : '' ?>><?= h($lib) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="champ-groupe">
            <label for="d-contr">Contraintes spécifiques</label>
            <input class="champ" id="d-contr" name="contraintes" type="text" maxlength="50" value="<?= h((string) $sel['contraintes_specifiques']) ?>"<?= $fige ? ' disabled' : '' ?>>
          </div>
          <label class="case"><input type="checkbox" name="consentement" value="1"<?= est_actif((string) $sel['consentement_rgpd']) ? ' checked' : '' ?><?= $fige ? ' disabled' : '' ?>> Consentement RGPD<?= $sel['date_consentement_rgpd'] ? ' (donné le ' . h(date_fr($sel['date_consentement_rgpd'])) . ')' : '' ?></label>
          <?= partial('ViewChampsLangues', ['toutes' => $toutesLangues, 'choisies' => $langSel, 'desactive' => $fige]) ?>

          <div class="champ-groupe">
            <span class="libelle-detail"><strong>Laboratoire</strong></span>
            <p class="detail-mail"><?= $labos ? h(implode(', ', $labos)) : 'Aucun rattachement' ?></p>
          </div>

          <p class="detail-mail">Compte créé le <?= h(date_fr($sel['date_creation_compte'])) ?></p>
          <?php if ($selSoi): ?>
            <p class="detail-mail">Vous ne pouvez pas modifier votre propre compte ici.</p>
          <?php endif; ?>

          <button class="bouton bouton-plein bouton-large" type="submit"<?= ($selSoi || est_anonymise($sel['email_utilisateur'])) ? ' disabled' : '' ?>>Enregistrer les modifications</button>
        </form>

        <div class="detail-contenu" style="margin-top:18px">
          <form method="post" action="" style="display:block;margin-bottom:10px">
            <?= csrf_champ() ?>
            <input type="hidden" name="action" value="reinit_mdp">
            <input type="hidden" name="id" value="<?= h($sel['id_utilisateur']) ?>">
            <button class="bouton bouton-contour bouton-moyen" type="submit"<?= ($selSoi || est_anonymise($sel['email_utilisateur'])) ? ' disabled' : '' ?>>Réinitialiser le mot de passe</button>
          </form>
          <button class="bouton bouton-danger bouton-moyen" type="button" data-suppr="<?= h($sel['id_utilisateur']) ?>" data-nom="<?= h($selNom) ?>"<?= $selProtege ? ' disabled' : '' ?>>Supprimer le compte</button>
        </div>
      <?php endif; ?>
      </aside>

      <dialog id="dlg-creer">
        <form class="dlg-form" method="post" action="">
          <?= csrf_champ() ?>
          <input type="hidden" name="action" value="creer">
          <h2>Créer un compte utilisateur</h2>
          <label>Prénom <input class="champ" type="text" name="prenom" required maxlength="50"></label>
          <label>Nom <input class="champ" type="text" name="nom" required maxlength="50"></label>
          <label>Courriel universitaire <input class="champ" type="email" name="email" required maxlength="50"></label>
          <label>Rôle
            <select class="champ" name="role">
              <?php foreach ($roles as $cle => $lib): ?>
                <option value="<?= h((string) $cle) ?>"><?= h($lib) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Date de naissance <input class="champ" type="date" name="date_naissance" min="1900-01-01" max="<?= date('Y-m-d') ?>"></label>
          <label>Genre
            <select class="champ" name="genre">
              <option value="">Non renseigné</option>
              <?php foreach (Utilisateur::GENRES as $k => $lib): ?><option value="<?= $k ?>"><?= h($lib) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label>Contraintes spécifiques <input class="champ" type="text" name="contraintes" maxlength="50" placeholder="ex. daltonisme, mobilité réduite…"></label>
          <label class="case"><input type="checkbox" name="consentement" value="1"> Consentement RGPD recueilli</label>
          <?= partial('ViewChampsLangues', ['toutes' => $toutesLangues, 'choisies' => []]) ?>
          <p class="entree-note">Un mot de passe provisoire sera généré et affiché une seule fois.</p>
          <div class="dlg-boutons">
            <button class="bouton bouton-contour" type="button" data-fermer>Annuler</button>
            <button class="bouton bouton-plein" type="submit">Créer le compte</button>
          </div>
        </form>
      </dialog>

      <dialog id="dlg-suppr">
        <form class="dlg-form" method="post" action="">
          <?= csrf_champ() ?>
          <input type="hidden" name="action" value="supprimer">
          <input type="hidden" name="id" id="suppr-id" value="">
          <h2>Confirmer la suppression</h2>
          <p>Le compte de <strong id="suppr-nom"></strong> sera <strong>supprimé définitivement</strong>, avec toutes ses données : profil, langues, inscriptions, rétributions et historique de connexion. Cette action est irréversible.</p>
          <label>S’il possède des créneaux ou des documents, les transférer à :
            <select class="champ" name="heritier" id="suppr-heritier">
              <option value="">— Aucun (suppression refusée s’il en possède) —</option>
              <?php foreach ($heritiers as $hh): ?>
                <option value="<?= h($hh['id_utilisateur']) ?>"><?= h(trim($hh['prenom_utilisateur'] . ' ' . $hh['nom_utilisateur'])) ?> (<?= h(libelle_role((string) $hh['role_utilisateur'])) ?>)</option>
              <?php endforeach; ?>
            </select>
          </label>
          <div class="dlg-boutons">
            <button class="bouton bouton-contour" type="button" data-fermer>Annuler</button>
            <button class="bouton bouton-danger" type="submit">Supprimer le compte</button>
          </div>
        </form>
      </dialog>

<?php ob_start(); ?>
  <script>
    document.querySelectorAll('[data-ouvrir]').forEach(b =>
      b.addEventListener('click', () => document.getElementById(b.dataset.ouvrir).showModal()));
    document.querySelectorAll('[data-fermer]').forEach(b =>
      b.addEventListener('click', () => b.closest('dialog').close()));
    document.querySelectorAll('[data-suppr]').forEach(b =>
      b.addEventListener('click', e => {
        e.stopPropagation();
        document.getElementById('suppr-id').value = b.dataset.suppr;
        document.getElementById('suppr-nom').textContent = b.dataset.nom;
        const sh = document.getElementById('suppr-heritier');
        sh.value = '';
        [...sh.options].forEach(o => { o.disabled = (o.value === b.dataset.suppr); });
        document.getElementById('dlg-suppr').showModal();
      }));
    document.querySelectorAll('#tableau tbody tr[data-href]').forEach(tr =>
      tr.addEventListener('click', e => {
        if (e.target.closest('button, a')) return;
        window.location.href = tr.dataset.href;
      }));
  </script>
<?php $scripts = ob_get_clean(); ?>
