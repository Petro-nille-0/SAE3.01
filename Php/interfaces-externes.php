<?php
$titre = 'Interfaces externes';
$css = ['/SAE3.01-1/Css/style.css', '/SAE3.01-1/Css/pages.css'];
$mainClass = 'contenu';
$actif = '';
require __DIR__ . '/Header.php';
?>
      <p class="fil">Tableau de bord / <strong>Interfaces externes</strong></p>

      <?php include __DIR__ . '/theme.php'; ?>

      <div class="entete">
        <div>
          <h1>Interfaces externes</h1>
          <p class="sous-titre">Connecter l’application aux services et fournisseurs externes</p>
        </div>
        <a class="bouton-retour" href="TableauDeBord.php">Retour</a>
      </div>

      <section class="duo">
        <article class="bloc">
          <h2>Services connectés</h2>
          <div class="liste">
          <div class="entree service selectionne">
            <div>
              <p class="entree-titre">LimeSurvey</p>
              <p class="entree-note">Questionnaires et résultats liés aux expérimentations</p>
              <p class="statut"><span class="pastille "></span>Connectée</p>
            </div>
            <button class="bouton bouton-auto" type="button">Configurer</button>
          </div>
          <div class="entree service">
            <div>
              <p class="entree-titre">Authentification unique</p>
              <p class="entree-note">Identifiants de l’université (SSO)</p>
              <p class="statut"><span class="pastille "></span>Connectée</p>
            </div>
            <button class="bouton bouton-auto" type="button">Configurer</button>
          </div>
          <div class="entree service">
            <div>
              <p class="entree-titre">Serveur de courriel (SMTP)</p>
              <p class="entree-note">Notifications et messages aux participants</p>
              <p class="statut"><span class="pastille "></span>Connecté</p>
            </div>
            <button class="bouton bouton-auto" type="button">Configurer</button>
          </div>
          <div class="entree service">
            <div>
              <p class="entree-titre">Envoi des restitutions</p>
              <p class="entree-note">Courriers et rapports</p>
              <p class="statut"><span class="pastille off"></span>Non configuré</p>
            </div>
            <button class="bouton bouton-auto" type="button">Configurer</button>
          </div>
          </div>
        </article>

        <article class="bloc">
          <h2>LimeSurvey</h2>
          <form class="formulaire" onsubmit="return false">
            <label>URL du serveur
              <input type="url" value="https://enquetes.umlab.fr/limesurvey">
            </label>
            <div class="ligne">
              <label>Identifiant <input type="text" value="umlab_api"></label>
              <label>Mot de passe ou jeton <input type="password" value="motdepasse"></label>
            </div>
            <div class="ligne">
              <label>Version de l’API
                <select><option>RemoteControl 2</option><option>RemoteControl 1</option></select>
              </label>
              <label>Synchronisation
                <select><option>Toutes les heures</option><option>Tous les jours</option><option>Manuelle</option></select>
              </label>
            </div>
            <label class="case"><input type="checkbox" checked> Associer automatiquement les questionnaires aux expérimentations</label>
            <p class="entree-note">Dernière synchronisation : 01/10/2026 à 08:00</p>
            <div class="ligne">
              <button class="bouton primaire" type="submit">Enregistrer</button>
              <button class="bouton" type="button">Tester la connexion</button>
            </div>
          </form>
        </article>
      </section>
    
<?php require __DIR__ . '/footer.php'; ?>
