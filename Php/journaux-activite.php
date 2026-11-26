<?php
$titre = 'Journaux d’activité';
$css = ['/SAE3.01-1/Css/style.css', '/SAE3.01-1/Css/pages.css'];
$mainClass = 'contenu';
$actif = '';
require __DIR__ . '/Header.php';
?>
      <p class="fil">Tableau de bord / <strong>Journaux d’activité</strong></p>

      <?php include __DIR__ . '/theme.php'; ?>

      <div class="entete">
        <div>
          <h1>Journaux d’activité</h1>
          <p class="sous-titre">Traçabilité des connexions et des actions des utilisateurs</p>
        </div>
        <div class="entete-actions"><a class="bouton-retour" href="TableauDeBord.php">Retour</a></div>
      </div>

      <section class="bloc pleine">
        <div class="barre">
          <input type="search" placeholder="Rechercher un acteur, une IP…" aria-label="Rechercher un acteur ou une IP">
          <select aria-label="Acteur"><option>Acteur : Tous</option></select>
          <select aria-label="Événement"><option>Événement : Tous</option><option>Connexion</option><option>Rôle</option><option>Expérimentation</option></select>
          <select aria-label="Période"><option>Période : 7 jours</option><option>24 heures</option><option>30 jours</option></select>
          <button class="bouton bouton-auto" type="button">Exporter (CSV)</button>
        </div>
        <div class="tableau-wrap">
          <table class="tableau">
            <thead><tr><th>Date</th><th>Acteur</th><th>Adresse IP</th><th>Début</th><th>Fin</th><th>Action</th><th>Résultat</th></tr></thead>
            <tbody>
              <tr><td>01/10/2026</td><td>[User 1]</td><td>192.168.1.24</td><td>09:42</td><td>—</td><td>Tentative de connexion (3ᵉ échec)</td>
              <td><span class="statut"><span class="pastille echec"></span>Échec</span></td></tr>
              <tr><td>01/10/2026</td><td>[User 2]</td><td>10.0.0.12</td><td>08:55</td><td>09:20</td><td>Session ouverte puis fermée</td>
              <td><span class="statut"><span class="pastille succes"></span>Succès</span></td></tr>
              <tr><td>01/10/2026</td><td>[Admin]</td><td>10.0.0.3</td><td>08:41</td><td>—</td><td>Rôle modifié : [User 3] → Enseignant-chercheur</td>
              <td><span class="statut"><span class="pastille succes"></span>Succès</span></td></tr>
              <tr><td>01/10/2026</td><td>[User 4]</td><td>10.0.0.27</td><td>08:30</td><td>08:52</td><td>Expérimentation « Expérience 1 » archivée</td>
              <td><span class="statut"><span class="pastille succes"></span>Succès</span></td></tr>
              <tr><td>30/09/2026</td><td>[User 5]</td><td>172.16.4.8</td><td>17:12</td><td>17:48</td><td>Inscription validée</td>
              <td><span class="statut"><span class="pastille succes"></span>Succès</span></td></tr>
              <tr><td>30/09/2026</td><td>[User 6]</td><td>203.0.113.45</td><td>16:03</td><td>—</td><td>Accès refusé à /admin (droits insuffisants)</td>
              <td><span class="statut"><span class="pastille echec"></span>Échec</span></td></tr>
              <tr><td>30/09/2026</td><td>[User 1]</td><td>192.168.1.24</td><td>15:58</td><td>—</td><td>Tentative de connexion (2ᵉ échec)</td>
              <td><span class="statut"><span class="pastille echec"></span>Échec</span></td></tr>
              <tr><td>30/09/2026</td><td>[Admin]</td><td>10.0.0.3</td><td>14:20</td><td>15:02</td><td>Interface LimeSurvey synchronisée</td>
              <td><span class="statut"><span class="pastille succes"></span>Succès</span></td></tr>
              <tr><td>30/09/2026</td><td>[User 7]</td><td>10.0.0.55</td><td>11:07</td><td>11:31</td><td>Questionnaire rempli</td>
              <td><span class="statut"><span class="pastille succes"></span>Succès</span></td></tr>
              <tr><td>30/09/2026</td><td>[User 8]</td><td>10.0.0.61</td><td>10:15</td><td>10:40</td><td>Profil participant mis à jour</td>
              <td><span class="statut"><span class="pastille succes"></span>Succès</span></td></tr>
            </tbody>
          </table>
        </div>
        <div class="pagination">
          <span class="entree-note">Affichage 1–10 sur 4 862 événements</span>
          <nav aria-label="Pagination">
            <button class="bouton bouton-auto" type="button">Précédent</button>
            <button class="bouton bouton-auto" type="button" aria-current="page">1</button>
            <button class="bouton bouton-auto" type="button">2</button>
            <button class="bouton bouton-auto" type="button">3</button>
            <button class="bouton bouton-auto" type="button">Suivant</button>
          </nav>
        </div>
      </section>
    
<?php require __DIR__ . '/footer.php'; ?>
