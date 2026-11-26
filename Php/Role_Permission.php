<?php
$titre = 'Rôles et permissions';
$css = ['/SAE3.01-1/Css/style.css', '/SAE3.01-1/Css/roles.css'];
$mainClass = 'contenu roles';
$actif = '';
require __DIR__ . '/Header.php';
?>
      <nav class="fil" aria-label="Fil d’Ariane">
        <a href="TableauDeBord.php">Tableau de bord</a>
        <span aria-hidden="true">›</span>
        <strong aria-current="page">Rôles et permissions</strong>
      </nav>

      <?php include __DIR__ . '/theme.php'; ?>

      <a class="retour" href="TableauDeBord.php">Retour</a>

      <div class="titre">
        <h1>Rôles et permissions</h1>
        <p class="sous-titre">Définir ce que chaque rôle peut consulter et modifier</p>
      </div>

      <div class="barre">
        <div class="groupe">
          <input class="champ champ-recherche" type="search" placeholder="Rechercher une permission…" aria-label="Rechercher une permission">
          <label class="champ champ-select">
            <select aria-label="Catégorie">
              <option>Catégorie : Toutes</option>
            </select>
          </label>
        </div>

        <button class="btn-contour btn-creer" type="button">Créer un rôle</button>

        <div class="groupe">
          <button class="btn-contour btn-annuler" type="button">Annuler</button>
          <button class="btn-plein" type="button">Enregistrer</button>
        </div>
      </div>

      <div class="tableau">
        <table>
          <colgroup>
            <col class="c-perm"><col><col><col><col><col><col>
          </colgroup>
          <thead>
            <tr>
              <th scope="col">Permission</th>
              <th scope="col">Participant</th>
              <th scope="col">Enseignant-chercheur</th>
              <th scope="col">Gestionnaire / Ingénieur</th>
              <th scope="col">Responsable d’équipe</th>
              <th scope="col">Directeur de laboratoire</th>
              <th scope="col">Administrateur</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <th scope="row">Consulter et s’inscrire aux expérimentations</th>
              <td class="oui"></td><td class="non"></td><td class="non"></td><td class="non"></td><td class="non"></td><td class="non"></td>
            </tr>
            <tr>
              <th scope="row">Créer et gérer ses expérimentations</th>
              <td class="non"></td><td class="oui"></td><td class="non"></td><td class="non"></td><td class="non"></td><td class="non"></td>
            </tr>
            <tr>
              <th scope="row">Valider les inscriptions et les créneaux</th>
              <td class="non"></td><td class="oui"></td><td class="oui"></td><td class="non"></td><td class="non"></td><td class="non"></td>
            </tr>
            <tr>
              <th scope="row">Gérer les ressources du laboratoire</th>
              <td class="non"></td><td class="non"></td><td class="oui"></td><td class="non"></td><td class="non"></td><td class="non"></td>
            </tr>
            <tr>
              <th scope="row">Gérer les rétributions des participants</th>
              <td class="non"></td><td class="oui"></td><td class="non"></td><td class="non"></td><td class="non"></td><td class="non"></td>
            </tr>
            <tr>
              <th scope="row">Consulter les expérimentations de l’équipe</th>
              <td class="non"></td><td class="non"></td><td class="non"></td><td class="oui"></td><td class="oui"></td><td class="non"></td>
            </tr>
            <tr>
              <th scope="row">Consulter les expérimentations du laboratoire</th>
              <td class="non"></td><td class="non"></td><td class="oui"></td><td class="non"></td><td class="oui"></td><td class="non"></td>
            </tr>
            <tr>
              <th scope="row">Accéder aux statistiques</th>
              <td class="non"></td><td class="oui"></td><td class="non"></td><td class="oui"></td><td class="oui"></td><td class="oui"></td>
            </tr>
            <tr>
              <th scope="row">Accéder aux rapports d’activité</th>
              <td class="non"></td><td class="non"></td><td class="non"></td><td class="oui"></td><td class="oui"></td><td class="oui"></td>
            </tr>
            <tr>
              <th scope="row">Gérer les comptes, rôles et permissions</th>
              <td class="non"></td><td class="non"></td><td class="non"></td><td class="non"></td><td class="non"></td><td class="oui"></td>
            </tr>
            <tr>
              <th scope="row">Accéder aux journaux d’activité</th>
              <td class="non"></td><td class="non"></td><td class="non"></td><td class="non"></td><td class="non"></td><td class="oui"></td>
            </tr>
            <tr>
              <th scope="row">Paramétrer l’application et les modèles globaux</th>
              <td class="non"></td><td class="non"></td><td class="non"></td><td class="non"></td><td class="non"></td><td class="oui"></td>
            </tr>
          </tbody>
        </table>
      </div>

      <p class="legende">✓ = autorisé &nbsp;·&nbsp; — = non autorisé</p>

    
<?php require __DIR__ . '/footer.php'; ?>
