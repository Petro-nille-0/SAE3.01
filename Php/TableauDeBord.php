<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
exiger_admin();

function compter(PDO $pdo, string $sql, array $params = []): int
{
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return (int) $st->fetchColumn();
}

function nb(int $n): string
{
    return number_format($n, 0, ',', "\u{00A0}");
}

$prenom = 'Administrateur';
$d = [
    'comptes' => 0, 'nouveaux' => 0, 'exp_en_cours' => 0, 'labos' => 0,
    'inactifs' => 0, 'a_archiver' => 0, 'pct_consent' => 0,
];
$erreurBdd = false;

try {
    $pdo = db();

    $st = $pdo->prepare('SELECT prenom_utilisateur FROM UTILISATEUR WHERE id_utilisateur = :id');
    $st->execute(['id' => (string) $_SESSION['id_utilisateur']]);
    $p = $st->fetchColumn();
    if (is_string($p) && $p !== '') {
        $prenom = $p;
    }

    $d['comptes']  = compter($pdo, 'SELECT COUNT(*) FROM UTILISATEUR');
    $d['nouveaux'] = compter($pdo, 'SELECT COUNT(*) FROM UTILISATEUR WHERE date_creation_compte >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)');

    $enCours = 'date_debut_exp <= CURDATE() AND date_fin_exp >= CURDATE()';
    $d['exp_en_cours'] = compter($pdo, "SELECT COUNT(*) FROM EXPERIMENTATION WHERE $enCours");
    $d['labos'] = compter($pdo, "SELECT COUNT(DISTINCT eq.id_labo) FROM EXPERIMENTATION ex JOIN EQUIPE eq ON eq.id_equipe = ex.id_equipe WHERE ex.date_debut_exp <= CURDATE() AND ex.date_fin_exp >= CURDATE()");

    // Comptes actifs, non administrateurs, créés il y a plus de 24 mois et sans inscription depuis 24 mois
    $d['inactifs'] = compter($pdo,
        "SELECT COUNT(*) FROM UTILISATEUR u
         WHERE COALESCE(LOWER(u.role_utilisateur), '') <> LOWER(:admin)
           AND COALESCE(" . SQL_ACTIF . ", 0) = 1
           AND u.date_creation_compte < DATE_SUB(CURDATE(), INTERVAL 24 MONTH)
           AND NOT EXISTS (SELECT 1 FROM INSCRIPTION i
                           WHERE i.id_utilisateur = u.id_utilisateur
                             AND i.date_inscription >= DATE_SUB(CURDATE(), INTERVAL 24 MONTH))",
        ['admin' => ROLE_ADMIN]);

    $d['a_archiver'] = compter($pdo,
        "SELECT COUNT(*) FROM EXPERIMENTATION
         WHERE date_fin_exp < DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
           AND LOWER(COALESCE(statut_exp, '')) NOT LIKE '%archiv%'");

    $st = $pdo->prepare(
        "SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN " . SQL_CONSENTEMENT . " THEN 1 ELSE 0 END), 0) AS ok
         FROM UTILISATEUR WHERE COALESCE(LOWER(role_utilisateur), '') <> LOWER(:admin)");
    $st->execute(['admin' => ROLE_ADMIN]);
    $c = $st->fetch();
    $d['pct_consent'] = ($c && (int) $c['total'] > 0) ? (int) round((int) $c['ok'] * 100 / (int) $c['total']) : 0;
} catch (PDOException $e) {
    error_log('Tableau de bord : ' . $e->getMessage());
    $erreurBdd = true;
}

$titre = 'Tableau de bord';
$css = ['/SAE3.01-1/Css/style.css', '/SAE3.01-1/Css/admin-ajouts.css'];
$mainClass = 'contenu';
$actif = 'dashboard';
require __DIR__ . '/Header.php';
?>

  <?php include __DIR__ . '/theme.php'; ?>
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
          <p class="kpi-label">Sessions actives</p>
          <p class="kpi-valeur">—</p>
          <p class="kpi-note">suivi des connexions non disponible</p>
        </div>
        <div class="kpi">
          <p class="kpi-label">Erreurs de connexion (24 h)</p>
          <p class="kpi-valeur">—</p>
          <p class="kpi-note">suivi des connexions non disponible</p>
        </div>
      </section>

      <section class="blocs">

        <article class="bloc">
          <h2>Actions rapides</h2>
          <div class="liste">
            <a class="bouton" href="utilisateurs.php">Gérer les comptes utilisateurs</a>
            <a class="bouton" href="Role_Permission.php">Gérer les rôles et permissions</a>
            <a class="bouton" href="parametres.php">Paramétrer l’application</a>
            <a class="bouton" href="interfaces-externes.php">Interfacer une application externe</a>
            <a class="bouton" href="modeles-experiences.php">Gérer les modèles d’expériences</a>
            <a class="bouton" href="journaux-activite.php">Consulter les journaux d’activité</a>
          </div>
        </article>

        <article class="bloc">
          <h2>Journal d’activité récent</h2>
          <div class="liste">
            <div class="entree">
              <p class="entree-titre">Journal non disponible</p>
              <p class="entree-note">Aucune table de journal n’existe encore dans la base.</p>
            </div>
            <a class="bouton bouton-auto" href="journaux-activite.php">Voir tous les journaux</a>
          </div>
        </article>

        <article class="bloc">
          <h2>Conformité RGPD</h2>
          <div class="liste">
            <div class="entree">
              <p class="entree-titre">Comptes inactifs depuis 24 mois</p>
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
            <a class="bouton bouton-auto" href="conformite-rgpd.php">Accéder à la conformité RGPD</a>
          </div>
        </article>

      </section>

<?php require __DIR__ . '/footer.php'; ?>
