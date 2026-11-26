<?php
$titre = 'Paramètres';
$css = ['/SAE3.01-1/Css/style.css', '/SAE3.01-1/Css/pages.css'];
$mainClass = 'contenu';
$actif = '';
require __DIR__ . '/Header.php';
?>
      <p class="fil">Tableau de bord / <strong>Paramètres</strong></p>

      <?php include __DIR__ . '/theme.php'; ?>

      <div class="entete">
        <div>
          <h1>Paramètres</h1>
          <p class="sous-titre">Identité, base de données et libellés de l’application</p>
        </div>
        <div class="entete-actions"><a class="bouton-retour" href="TableauDeBord.php">Retour</a><div class="groupe"><button class="bouton bouton-auto" type="button">Annuler</button><button class="bouton bouton-auto primaire" type="submit" form="parametres">Enregistrer</button></div></div>
      </div>

      <form class="duo" onsubmit="return false" id="parametres">
        <article class="bloc">
          <h2>Application</h2>
          <div class="formulaire">
            <label>Nom de l’application <input type="text" value="UMLAB"></label>
            <div class="ligne">
              <label>Langue par défaut <select><option>Français</option><option>English</option></select></label>
              <label>Thème par défaut <select><option>Clair</option><option>Sombre</option></select></label>
            </div>
            <fieldset>
              <legend>Langues disponibles</legend>
              <div class="ligne">
                <label class="case"><input type="checkbox" checked> Français</label>
                <label class="case"><input type="checkbox" checked> English</label>
              </div>
            </fieldset>
          </div>
        </article>

        <article class="bloc">
          <h2>Base de données</h2>
          <div class="formulaire">
            <label>Type de base <select><option>MySQL</option><option>PostgreSQL</option><option>MariaDB</option></select></label>
            <label>URL de connexion <input type="text" value="jdbc:mysql://localhost:3306/umlab"></label>
            <div class="ligne">
              <label>Identifiant <input type="text" value="umlab_app"></label>
              <label>Mot de passe <input type="password" value="motdepasse"></label>
            </div>
            <button class="bouton bouton-auto" type="button">Tester la connexion</button>
          </div>
        </article>
      </form>

      <section class="bloc pleine">
        <h2>Libellés de l’interface</h2>
        <div class="tableau-wrap">
          <table class="tableau">
            <thead><tr><th>Clé</th><th>Libellé par défaut</th><th>Libellé personnalisé</th><th>Actions</th></tr></thead>
            <tbody>
              <tr><td>login.bouton</td><td>Se connecter</td><td>Connexion</td>
              <td class="actions"><button class="bouton bouton-auto" type="button">Modifier</button> <button class="bouton bouton-auto" type="button">Réinitialiser</button></td></tr>
              <tr><td>experience.creer</td><td>Créer une expérimentation</td><td>Nouvelle expérience</td>
              <td class="actions"><button class="bouton bouton-auto" type="button">Modifier</button> <button class="bouton bouton-auto" type="button">Réinitialiser</button></td></tr>
            </tbody>
          </table>
        </div>
      </section>
    
<?php require __DIR__ . '/footer.php'; ?>
