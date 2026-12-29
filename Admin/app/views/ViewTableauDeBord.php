
  <?= partial('ViewBoutonTheme', compact('themeAutre')) ?>
      <p class="fil">Tableau de bord</p>

      <h1>Bienvenue <?= h($prenom) ?> !</h1>
      <p class="sous-titre">Espace administrateur – vue d’ensemble de l’application</p>

      <?php if ($erreurBdd): ?>
        <div class="message erreur" role="alert">Certaines données n’ont pas pu être chargées (voir le journal d’erreurs du serveur).</div>
      <?php endif; ?>

      <section class="kpis" aria-label="Indicateurs clés">
        <div class="kpi">
          <p class="kpi-label">Comptes utilisateurs</p>
          <p class="kpi-valeur"><?= nb($d['comptes']) ?></p>
          <p class="kpi-note">+ <?= nb($d['nouveaux']) ?> cette semaine</p>
        </div>
        <div class="kpi">
          <p class="kpi-label">Expériences en cours</p>
          <p class="kpi-valeur"><?= nb($d['exp_en_cours']) ?></p>
          <p class="kpi-note">réparties sur <?= nb($d['labos']) ?> laboratoire<?= $d['labos'] > 1 ? 's' : '' ?></p>
        </div>
        <div class="kpi">
          <p class="kpi-label">Utilisateurs actifs</p>
          <p class="kpi-valeur"><?= $d['actifs_30min'] === null ? '—' : nb($d['actifs_30min']) ?></p>
          <p class="kpi-note"><?= $d['actifs_30min'] === null ? 'journal non disponible' : 'actifs ces 30 dernières minutes' ?></p>
        </div>
        <div class="kpi">
          <p class="kpi-label">Erreurs de connexion (24 h)</p>
          <p class="kpi-valeur"><?= $d['echecs_24h'] === null ? '—' : nb($d['echecs_24h']) ?></p>
          <p class="kpi-note"><?= $d['echecs_24h'] === null ? 'journal non disponible' : 'tentatives échouées' ?></p>
        </div>
      </section>

      <section class="blocs">

        <article class="bloc">
          <h2>Actions rapides</h2>
          <div class="liste">
            <a class="bouton" href="<?= h(url('utilisateurs')) ?>">Gérer les comptes utilisateurs</a>
            <a class="bouton" href="<?= h(url('roles')) ?>">Gérer les rôles et permissions</a>
            <a class="bouton" href="<?= h(url('parametres')) ?>">Paramétrer l’application</a>
            <a class="bouton" href="<?= h(url('interfaces')) ?>">Interfacer une application externe</a>
            <a class="bouton" href="<?= h(url('modeles')) ?>">Gérer les modèles d’expériences</a>
            <a class="bouton" href="<?= h(url('journaux')) ?>">Consulter les journaux d’activité</a>
          </div>
        </article>

        <article class="bloc">
          <h2>Journal d’activité récent</h2>
          <div class="liste">
            <?php if ($recent === null): ?>
            <div class="entree">
              <p class="entree-titre">Journal non disponible</p>
              <p class="entree-note">La table JOURNAL n’existe pas encore (voir sql/admin.sql).</p>
            </div>
            <?php elseif (!$recent): ?>
            <div class="entree"><p class="entree-titre">Aucune activité enregistrée</p></div>
            <?php else: foreach ($recent as $r): ?>
            <div class="entree">
              <p class="entree-titre"><?= h($r['action_journal']) ?></p>
              <p class="entree-note"><?= h(acteur_affiche($r['prenom_utilisateur'], $r['nom_utilisateur'], $r['id_utilisateur'])) ?> · <?= h(date('d/m/Y H:i', strtotime((string) $r['date_debut']))) ?><?= $r['resultat'] === 'succes' ? '' : ' · échec' ?></p>
            </div>
            <?php endforeach; endif; ?>
            <a class="bouton bouton-auto" href="<?= h(url('journaux')) ?>">Voir tous les journaux</a>
          </div>
        </article>

        <article class="bloc">
          <h2>Conformité RGPD</h2>
          <div class="liste">
            <div class="entree">
              <p class="entree-titre">Comptes inactifs depuis <?= Parametre::int('rgpd.inactivite_mois') ?> mois</p>
              <p class="entree-texte"><?= nb($d['inactifs']) ?> compte<?= $d['inactifs'] > 1 ? 's' : '' ?> à anonymiser</p>
              <p class="statut"><span class="pastille<?= $d['inactifs'] > 0 ? ' a-traiter' : '' ?>"></span><?= $d['inactifs'] > 0 ? 'À traiter' : 'Conforme' ?></p>
            </div>
            <div class="entree">
              <p class="entree-titre">Expériences terminées</p>
              <p class="entree-texte"><?= nb($d['a_archiver']) ?> expérience<?= $d['a_archiver'] > 1 ? 's' : '' ?> à archiver</p>
              <p class="statut"><span class="pastille<?= $d['a_archiver'] > 0 ? ' a-traiter' : '' ?>"></span><?= $d['a_archiver'] > 0 ? 'À traiter' : 'Conforme' ?></p>
            </div>
            <div class="entree">
              <p class="entree-titre">Consentements</p>
              <p class="entree-texte"><?= $d['pct_consent'] ?> % des utilisateurs ont un consentement valide</p>
              <p class="statut"><span class="pastille<?= $d['pct_consent'] < 95 ? ' a-traiter' : '' ?>"></span><?= $d['pct_consent'] < 95 ? 'À traiter' : 'Conforme' ?></p>
            </div>
            <a class="bouton bouton-auto" href="<?= h(url('rgpd')) ?>">Accéder à la conformité RGPD</a>
          </div>
        </article>

      </section>

