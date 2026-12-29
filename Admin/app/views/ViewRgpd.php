      <p class="fil">Tableau de bord / <strong>Conformité RGPD</strong></p>

      <?= partial('ViewBoutonTheme', compact('themeAutre')) ?>

      <div class="entete">
        <div>
          <h1>Conformité RGPD</h1>
          <p class="sous-titre">Consentements, anonymisation et archivage des données</p>
        </div>
        <a class="bouton-retour" href="<?= h(url('tableau-de-bord')) ?>">Retour</a>
      </div>

      <?= flash_afficher() ?>
      <?php if ($erreurBdd): ?><div class="message erreur" role="alert">Certaines données n’ont pas pu être chargées (tables DEMANDE_RGPD / PARAMETRE créées ? voir sql/admin.sql).</div><?php endif; ?>

      <section class="kpis" aria-label="Indicateurs de conformité">
        <div class="kpi">
          <p class="kpi-label">Consentements valides</p>
          <p class="kpi-valeur"><?= $pct ?> %</p>
          <p class="kpi-note">des utilisateurs (hors admins)</p>
        </div>
        <div class="kpi">
          <p class="kpi-label">Comptes à anonymiser</p>
          <p class="kpi-valeur"><?= $nbInactifs ?></p>
          <p class="kpi-note">inactifs depuis plus de <?= $moisInact ?> mois</p>
        </div>
        <div class="kpi">
          <p class="kpi-label">Expériences à archiver</p>
          <p class="kpi-valeur"><?= $nbArchiver ?></p>
          <p class="kpi-note">terminées depuis plus de <?= $moisArch ?> mois</p>
        </div>
        <div class="kpi">
          <p class="kpi-label">Demandes en attente</p>
          <p class="kpi-valeur"><?= count($demandes) ?></p>
          <p class="kpi-note">accès ou suppression de données</p>
        </div>
      </section>

      <section class="duo">
        <article class="bloc">
          <h2>Règles de conservation</h2>
          <form class="formulaire" method="post" action="">
            <?= csrf_champ() ?>
            <input type="hidden" name="action" value="regles">
            <label>Conservation des données des participants
              <select name="conservation">
                <option value="6"<?= (Parametre::get('rgpd.conservation_mois') === '6' ? ' selected' : '') ?>>Six mois après la fin de l’expérience</option>
                <option value="12"<?= (Parametre::get('rgpd.conservation_mois') === '12' ? ' selected' : '') ?>>12 mois</option>
                <option value="24"<?= (Parametre::get('rgpd.conservation_mois') === '24' ? ' selected' : '') ?>>24 mois</option>
              </select>
            </label>
            <label>Inactivité avant anonymisation d’un compte
              <select name="inactivite">
                <option value="12"<?= (Parametre::get('rgpd.inactivite_mois') === '12' ? ' selected' : '') ?>>12 mois</option>
                <option value="24"<?= (Parametre::get('rgpd.inactivite_mois') === '24' ? ' selected' : '') ?>>24 mois</option>
                <option value="36"<?= (Parametre::get('rgpd.inactivite_mois') === '36' ? ' selected' : '') ?>>36 mois</option>
              </select>
            </label>
            <label>Archivage d’une expérimentation terminée depuis
              <select name="archivage">
                <option value="6"<?= (Parametre::get('rgpd.archivage_mois') === '6' ? ' selected' : '') ?>>6 mois</option>
                <option value="12"<?= (Parametre::get('rgpd.archivage_mois') === '12' ? ' selected' : '') ?>>12 mois</option>
                <option value="24"<?= (Parametre::get('rgpd.archivage_mois') === '24' ? ' selected' : '') ?>>24 mois</option>
              </select>
            </label>
            <button class="bouton primaire" type="submit">Enregistrer les règles</button>
          </form>
        </article>

        <article class="bloc">
          <h2>À traiter</h2>
          <div class="liste">
            <div class="entree service">
              <div>
                <p class="entree-titre"><?= $nbInactifs ?> compte<?= $nbInactifs > 1 ? 's' : '' ?> inactif<?= $nbInactifs > 1 ? 's' : '' ?></p>
                <p class="entree-note">Inactifs depuis plus de <?= $moisInact ?> mois</p>
                <p class="statut"><span class="pastille<?= $nbInactifs > 0 ? ' a-traiter' : '' ?>"></span><?= $nbInactifs > 0 ? 'À traiter' : 'Conforme' ?></p>
              </div>
              <div class="groupe">
                <a class="bouton bouton-auto" href="<?= h(url('rgpd', ['voir' => 'inactifs'])) ?>">Voir la liste</a>
                <form method="post" action="" onsubmit="return confirm('Anonymiser définitivement ces comptes ?')">
                  <?= csrf_champ() ?><input type="hidden" name="action" value="anonymiser_inactifs">
                  <button class="bouton bouton-auto" type="submit"<?= $nbInactifs === 0 ? ' disabled' : '' ?>>Anonymiser</button>
                </form>
              </div>
            </div>
            <div class="entree service">
              <div>
                <p class="entree-titre"><?= $nbArchiver ?> expérience<?= $nbArchiver > 1 ? 's' : '' ?> terminée<?= $nbArchiver > 1 ? 's' : '' ?></p>
                <p class="entree-note">Prêtes à être archivées</p>
                <p class="statut"><span class="pastille<?= $nbArchiver > 0 ? ' a-traiter' : '' ?>"></span><?= $nbArchiver > 0 ? 'À traiter' : 'Conforme' ?></p>
              </div>
              <div class="groupe">
                <a class="bouton bouton-auto" href="<?= h(url('rgpd', ['voir' => 'archives'])) ?>">Voir la liste</a>
                <form method="post" action="" onsubmit="return confirm('Archiver ces expérimentations ?')">
                  <?= csrf_champ() ?><input type="hidden" name="action" value="archiver">
                  <button class="bouton bouton-auto" type="submit"<?= $nbArchiver === 0 ? ' disabled' : '' ?>>Archiver</button>
                </form>
              </div>
            </div>
            <?php foreach ($demandes as $d): ?>
            <div class="entree service">
              <div>
                <p class="entree-titre">Demande de <?= $d['type_demande'] === 'suppression' ? 'suppression' : 'accès' ?> – <?= h(acteur_affiche($d['prenom_utilisateur'], $d['nom_utilisateur'], $d['id_utilisateur'])) ?></p>
                <p class="entree-note">Reçue le <?= h(date('d/m/Y', strtotime((string) $d['date_demande']))) ?></p>
                <p class="statut"><span class="pastille a-traiter"></span>En attente</p>
              </div>
              <div class="groupe">
                <?php foreach (['accepter' => 'Traiter', 'refuser' => 'Refuser'] as $dec => $lib): ?>
                <form method="post" action="">
                  <?= csrf_champ() ?><input type="hidden" name="action" value="demande">
                  <input type="hidden" name="id_demande" value="<?= (int) $d['id_demande'] ?>"><input type="hidden" name="decision" value="<?= $dec ?>">
                  <button class="bouton bouton-auto" type="submit"><?= $lib ?></button>
                </form>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endforeach; ?>
            <div class="entree service">
              <div>
                <p class="entree-titre">Registre des traitements</p>
                <p class="entree-note">Export CSV généré à la demande</p>
                <p class="statut"><span class="pastille"></span>Disponible</p>
              </div>
              <div class="groupe"><a class="bouton bouton-auto" href="<?= h(url('rgpd-registre')) ?>">Exporter</a></div>
            </div>
          </div>
        </article>
      </section>

      <?php if ($voir === 'inactifs' || $voir === 'archives'): ?>
      <section class="bloc pleine">
        <h2><?= $voir === 'inactifs' ? 'Comptes inactifs (100 premiers)' : 'Expérimentations à archiver (100 premières)' ?></h2>
        <div class="tableau-wrap">
          <table class="tableau">
          <?php if ($voir === 'inactifs'): ?>
            <thead><tr><th>Utilisateur</th><th>Courriel</th><th>Créé le</th></tr></thead>
            <tbody>
            <?php foreach ($liste as $u): ?>
              <tr><td><?= h(trim($u['prenom_utilisateur'] . ' ' . $u['nom_utilisateur'])) ?></td><td><?= h($u['email_utilisateur']) ?></td><td><?= h(date('d/m/Y', strtotime((string) $u['date_creation_compte']))) ?></td></tr>
            <?php endforeach; if (!$liste): ?><tr><td colspan="3">Aucun compte.</td></tr><?php endif; ?>
            </tbody>
          <?php else: ?>
            <thead><tr><th>Expérimentation</th><th>Fin</th><th>Statut</th></tr></thead>
            <tbody>
            <?php foreach ($liste as $x): ?>
              <tr><td><?= h((string) ($x['titre_exp'] ?? $x['nom_exp'] ?? ('#' . ($x['id_exp'] ?? $x['id_experimentation'] ?? '?')))) ?></td><td><?= h(date('d/m/Y', strtotime((string) $x['date_fin_exp']))) ?></td><td><?= h((string) $x['statut_exp']) ?></td></tr>
            <?php endforeach; if (!$liste): ?><tr><td colspan="3">Aucune expérimentation.</td></tr><?php endif; ?>
            </tbody>
          <?php endif; ?>
          </table>
        </div>
      </section>
      <?php endif; ?>
    
