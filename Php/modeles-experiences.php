<?php
$titre = 'Modèles d’expériences';
$css = ['/SAE3.01-1/Css/style.css', '/SAE3.01-1/Css/pages.css'];
$mainClass = 'contenu';
$actif = '';
require __DIR__ . '/Header.php';
?>
      <p class="fil">Tableau de bord / <strong>Modèles d’expériences</strong></p>

      <?php include __DIR__ . '/theme.php'; ?>

      <div class="entete">
        <div>
          <h1>Modèles d’expériences</h1>
          <p class="sous-titre">Modèles globaux proposés aux enseignants-chercheurs</p>
        </div>
        <a class="bouton-retour" href="TableauDeBord.php">Retour</a>
      </div>

      <section class="duo duo-large">
        <article class="bloc">
          <div class="barre">
            <input type="search" placeholder="Rechercher un modèle…" aria-label="Rechercher un modèle">
            <select aria-label="Filtrer par statut"><option>Statut : Tous</option><option>Publié</option><option>Brouillon</option><option>Archivé</option></select>
            <button class="bouton bouton-auto primaire" type="button">Créer un modèle</button>
          </div>
          <div class="tableau-wrap">
            <table class="tableau">
              <thead><tr><th>Modèle</th><th>Utilisations</th><th>Modifié le</th><th>Statut</th><th>Actions</th></tr></thead>
              <tbody>
              <tr>
                <td><strong>Étude comportementale en laboratoire</strong><br><span class="entree-note">Sciences cognitives</span></td>
                <td>14</td><td>12/09/2026</td>
                <td><span class="statut"><span class="pastille "></span>Publié</span></td>
                <td class="actions"><button class="bouton bouton-auto" type="button">Modifier</button> <button class="bouton bouton-auto" type="button">Dupliquer</button> <button class="bouton bouton-auto" type="button">Archiver</button></td>
              </tr>
              <tr>
                <td><strong>Enquête par questionnaire</strong><br><span class="entree-note">Via LimeSurvey</span></td>
                <td>22</td><td>03/09/2026</td>
                <td><span class="statut"><span class="pastille "></span>Publié</span></td>
                <td class="actions"><button class="bouton bouton-auto" type="button">Modifier</button> <button class="bouton bouton-auto" type="button">Dupliquer</button> <button class="bouton bouton-auto" type="button">Archiver</button></td>
              </tr>
              <tr>
                <td><strong>Entretien individuel</strong><br><span class="entree-note">Sciences sociales</span></td>
                <td>9</td><td>28/08/2026</td>
                <td><span class="statut"><span class="pastille "></span>Publié</span></td>
                <td class="actions"><button class="bouton bouton-auto" type="button">Modifier</button> <button class="bouton bouton-auto" type="button">Dupliquer</button> <button class="bouton bouton-auto" type="button">Archiver</button></td>
              </tr>
              <tr>
                <td><strong>Test d’utilisabilité</strong><br><span class="entree-note">Informatique · IHM</span></td>
                <td>6</td><td>11/07/2026</td>
                <td><span class="statut"><span class="pastille "></span>Publié</span></td>
                <td class="actions"><button class="bouton bouton-auto" type="button">Modifier</button> <button class="bouton bouton-auto" type="button">Dupliquer</button> <button class="bouton bouton-auto" type="button">Archiver</button></td>
              </tr>
              <tr>
                <td><strong>Expérience en réalité virtuelle</strong><br><span class="entree-note">Informatique</span></td>
                <td>3</td><td>05/09/2026</td>
                <td><span class="statut"><span class="pastille a-traiter"></span>Brouillon</span></td>
                <td class="actions"><button class="bouton bouton-auto" type="button">Modifier</button> <button class="bouton bouton-auto" type="button">Dupliquer</button> <button class="bouton bouton-auto" type="button">Archiver</button></td>
              </tr>
              <tr>
                <td><strong>Étude longitudinale multi-sessions</strong><br><span class="entree-note">Sciences cognitives</span></td>
                <td>5</td><td>20/06/2026</td>
                <td><span class="statut"><span class="pastille "></span>Publié</span></td>
                <td class="actions"><button class="bouton bouton-auto" type="button">Modifier</button> <button class="bouton bouton-auto" type="button">Dupliquer</button> <button class="bouton bouton-auto" type="button">Archiver</button></td>
              </tr>
              <tr>
                <td><strong>Ancien modèle 2022</strong><br><span class="entree-note">Archivé</span></td>
                <td>0</td><td>01/09/2022</td>
                <td><span class="statut"><span class="pastille off"></span>Archivé</span></td>
                <td class="actions"><button class="bouton bouton-auto" type="button">Modifier</button> <button class="bouton bouton-auto" type="button">Dupliquer</button> <button class="bouton bouton-auto" type="button">Archiver</button></td>
              </tr>
              </tbody>
            </table>
          </div>
          <div class="pagination">
            <span class="entree-note">1–7 sur 7 modèles</span>
            <nav aria-label="Pagination">
              <button class="bouton bouton-auto" type="button">Précédent</button>
              <button class="bouton bouton-auto" type="button" aria-current="page">1</button>
              <button class="bouton bouton-auto" type="button">2</button>
              <button class="bouton bouton-auto" type="button">3</button>
              <button class="bouton bouton-auto" type="button">Suivant</button>
            </nav>
          </div>
        </article>

        <article class="bloc">
          <h2>Étude comportementale</h2>
          <p class="entree-note">Modèle global · 14 utilisations</p>
          <form class="formulaire" onsubmit="return false">
            <label>Nom du modèle <input type="text" value="Étude comportementale en laboratoire"></label>
            <div class="ligne">
              <label>Sessions <input type="number" value="3" min="1"></label>
              <label>Durée (min) <input type="number" value="45" min="5"></label>
            </div>
            <label>Restreindre par défaut
              <select><option>Contrôle (2-4)</option><option>Aucune restriction</option></select>
            </label>
            <fieldset>
              <legend>Options par défaut</legend>
              <label class="case"><input type="checkbox" checked> Consentement obligatoire</label>
              <label class="case"><input type="checkbox" checked> Validation de l’inscription par le responsable</label>
              <label class="case"><input type="checkbox"> Choix de plusieurs créneaux</label>
            </fieldset>
            <button class="bouton primaire" type="submit">Enregistrer le modèle</button>
          </form>
        </article>
      </section>
    
<?php require __DIR__ . '/footer.php'; ?>
