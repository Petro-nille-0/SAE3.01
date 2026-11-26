<?php
$titre = 'Conformité RGPD';
$css = ['/SAE3.01-1/Css/style.css', '/SAE3.01-1/Css/pages.css'];
$mainClass = 'contenu';
$actif = '';
require __DIR__ . '/Header.php';
?>
      <p class="fil">Tableau de bord / <strong>Conformité RGPD</strong></p>

      <?php include __DIR__ . '/theme.php'; ?>

      <div class="entete">
        <div>
          <h1>Conformité RGPD</h1>
          <p class="sous-titre">Consentements, anonymisation et archivage des données</p>
        </div>
        <a class="bouton-retour" href="TableauDeBord.php">Retour</a>
      </div>

      <section class="kpis" aria-label="Indicateurs de conformité">
        <div class="kpi">
          <p class="kpi-label">Consentements valides</p>
          <p class="kpi-valeur">98 %</p>
          <p class="kpi-note">des participants suivis</p>
        </div>
        <div class="kpi">
          <p class="kpi-label">Comptes à anonymiser</p>
          <p class="kpi-valeur">12</p>
          <p class="kpi-note">inactifs depuis plus de 24 mois</p>
        </div>
        <div class="kpi">
          <p class="kpi-label">Expériences à archiver</p>
          <p class="kpi-valeur">3</p>
          <p class="kpi-note">terminées depuis plus de 12 mois</p>
        </div>
        <div class="kpi">
          <p class="kpi-label">Demandes en attente</p>
          <p class="kpi-valeur">1</p>
          <p class="kpi-note">accès ou suppression de données</p>
        </div>
      </section>

      <section class="duo">
        <article class="bloc">
          <h2>Règles de conservation</h2>
          <form class="formulaire" onsubmit="return false">
            <label>Conservation des données des participants
              <select><option>Six mois après la fin de l’expérience</option><option>12 mois</option><option>24 mois</option></select>
            </label>
            <label>Inactivité avant anonymisation d’un compte
              <select><option>24 mois</option><option>12 mois</option><option>36 mois</option></select>
            </label>
            <fieldset>
              <legend>Automatismes</legend>
              <label class="case"><input type="checkbox" checked> Anonymiser automatiquement les comptes inactifs</label>
              <label class="case"><input type="checkbox" checked> Archiver automatiquement les expériences terminées</label>
              <label class="case"><input type="checkbox"> Rappeler le consentement chaque année</label>
            </fieldset>
            <button class="bouton primaire" type="submit">Enregistrer les règles</button>
          </form>
        </article>

        <article class="bloc">
          <h2>À traiter</h2>
          <div class="liste">
            <div class="entree service">
              <div>
                <p class="entree-titre">12 comptes inactifs</p>
                <p class="entree-note">Inactifs depuis plus de 24 mois</p>
                <p class="statut"><span class="pastille a-traiter"></span>À traiter</p>
              </div>
              <div class="groupe"><button class="bouton bouton-auto" type="button">Voir la liste</button><button class="bouton bouton-auto" type="button">Anonymiser</button></div>
            </div>
            <div class="entree service">
              <div>
                <p class="entree-titre">3 expériences terminées</p>
                <p class="entree-note">Prêtes à être archivées</p>
                <p class="statut"><span class="pastille a-traiter"></span>À traiter</p>
              </div>
              <div class="groupe"><button class="bouton bouton-auto" type="button">Voir la liste</button><button class="bouton bouton-auto" type="button">Archiver</button></div>
            </div>
            <div class="entree service">
              <div>
                <p class="entree-titre">Demande de suppression – [User 8]</p>
                <p class="entree-note">Reçue le 29/09/2026</p>
                <p class="statut"><span class="pastille a-traiter"></span>En attente</p>
              </div>
              <div class="groupe"><button class="bouton bouton-auto" type="button">Traiter</button></div>
            </div>
            <div class="entree service">
              <div>
                <p class="entree-titre">Registre des traitements</p>
                <p class="entree-note">Dernier export : 15/09/2026</p>
                <p class="statut"><span class="pastille "></span>À jour</p>
              </div>
              <div class="groupe"><button class="bouton bouton-auto" type="button">Exporter</button></div>
            </div>
          </div>
        </article>
      </section>
    
<?php require __DIR__ . '/footer.php'; ?>
