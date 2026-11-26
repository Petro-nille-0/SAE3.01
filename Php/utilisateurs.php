<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
exiger_admin();

$pdo = db();
$moi = (string) $_SESSION['id_utilisateur'];
const PAR_PAGE = 10;
const COLONNES = 'id_utilisateur, nom_utilisateur, prenom_utilisateur, email_utilisateur, role_utilisateur, compte_actif, date_creation_compte';

// ---------------------------------------------------------------- Fonctions

function roles_connus(PDO $pdo): array
{
    $roles = ROLES_LIBELLES;
    $cles = array_map('strtolower', array_keys($roles));
    foreach ($pdo->query('SELECT DISTINCT role_utilisateur FROM UTILISATEUR WHERE role_utilisateur IS NOT NULL') as $l) {
        $v = (string) $l['role_utilisateur'];
        if ($v !== '' && !in_array(strtolower($v), $cles, true)) {
            $roles[$v] = $v;
            $cles[] = strtolower($v);
        }
    }
    return $roles;
}

function trouver(PDO $pdo, string $id): ?array
{
    $st = $pdo->prepare('SELECT ' . COLONNES . ' FROM UTILISATEUR WHERE id_utilisateur = :id');
    $st->execute(['id' => $id]);
    $u = $st->fetch();
    return $u === false ? null : $u;
}

function est_admin(array $u): bool
{
    return strtolower((string) $u['role_utilisateur']) === strtolower(ROLE_ADMIN);
}

function autres_admins_actifs(PDO $pdo, string $id): int
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM UTILISATEUR
        WHERE LOWER(role_utilisateur) = LOWER(:a) AND COALESCE(' . SQL_ACTIF . ', 0) = 1 AND id_utilisateur <> :id');
    $st->execute(['a' => ROLE_ADMIN, 'id' => $id]);
    return (int) $st->fetchColumn();
}

function mot_de_passe_provisoire(): string
{
    $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $mdp = '';
    for ($i = 0; $i < 12; $i++) {
        $mdp .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $mdp;
}

function lien(array $extra = []): string
{
    $p = array_filter(array_merge($_GET, $extra), static fn($v) => $v !== '' && $v !== null);
    return $_SERVER['SCRIPT_NAME'] . ($p ? '?' . http_build_query($p) : '');
}

function date_fr(?string $d): string
{
    return ($d && strtotime($d)) ? date('d/m/Y', strtotime($d)) : '—';
}

// ---------------------------------------------------------------- Actions (POST)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $action = (string) ($_POST['action'] ?? '');
    $id = trim((string) ($_POST['id'] ?? ''));

    try {
        if ($action === 'modifier') {
            $u = trouver($pdo, $id);
            if ($u === null) {
                throw new RuntimeException('Utilisateur introuvable.');
            }
            $role = (string) ($_POST['role'] ?? '');
            $actif = (($_POST['actif'] ?? '1') === '1');
            if (!array_key_exists($role, roles_connus($pdo))) {
                throw new RuntimeException('Rôle invalide.');
            }
            $resteAdmin = strtolower($role) === strtolower(ROLE_ADMIN);
            if ($id === $moi && (!$resteAdmin || !$actif)) {
                throw new RuntimeException('Vous ne pouvez pas retirer votre propre rôle ni désactiver votre propre compte.');
            }
            if (est_admin($u) && (!$resteAdmin || !$actif) && autres_admins_actifs($pdo, $id) < 1) {
                throw new RuntimeException('Impossible : ce serait le dernier administrateur actif.');
            }
            $st = $pdo->prepare('UPDATE UTILISATEUR SET role_utilisateur = :r, compte_actif = :a WHERE id_utilisateur = :id');
            $st->execute(['r' => $role, 'a' => $actif ? VAL_OUI : VAL_NON, 'id' => $id]);
            flash('ok', 'Modifications enregistrées.');

        } elseif ($action === 'creer') {
            $prenom = trim((string) ($_POST['prenom'] ?? ''));
            $nom    = trim((string) ($_POST['nom'] ?? ''));
            $email  = trim((string) ($_POST['email'] ?? ''));
            $role   = (string) ($_POST['role'] ?? '');
            if ($prenom === '' || $nom === '' || $email === '') {
                throw new RuntimeException('Prénom, nom et courriel sont obligatoires.');
            }
            if (strlen($prenom) > 50 || strlen($nom) > 50 || strlen($email) > 50) {
                throw new RuntimeException('Les champs sont limités à 50 caractères.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Adresse de courriel invalide.');
            }
            if (!array_key_exists($role, roles_connus($pdo))) {
                throw new RuntimeException('Rôle invalide.');
            }
            $st = $pdo->prepare('SELECT COUNT(*) FROM UTILISATEUR WHERE LOWER(email_utilisateur) = LOWER(:e)');
            $st->execute(['e' => $email]);
            if ((int) $st->fetchColumn() > 0) {
                throw new RuntimeException('Un compte existe déjà avec ce courriel.');
            }
            $mdp = mot_de_passe_provisoire();
            $st = $pdo->prepare('INSERT INTO UTILISATEUR
                (id_utilisateur, nom_utilisateur, prenom_utilisateur, email_utilisateur, mot_de_passe_hash,
                 role_utilisateur, date_creation_compte, compte_actif, consentement_rgpd)
                VALUES (:id, :nom, :prenom, :email, :hash, :role, CURDATE(), :actif, :consent)');
            $st->execute([
                'id' => 'U' . bin2hex(random_bytes(8)), 'nom' => $nom, 'prenom' => $prenom, 'email' => $email,
                'hash' => password_hash($mdp, PASSWORD_DEFAULT), 'role' => $role,
                'actif' => VAL_OUI, 'consent' => VAL_NON,
            ]);
            flash('ok', "Compte créé. Mot de passe provisoire (affiché une seule fois, à transmettre à l’utilisateur) : $mdp");

        } elseif ($action === 'supprimer') {
            // L'admin n'a pas le droit DELETE : on anonymise et on désactive le compte (UPDATE).
            $u = trouver($pdo, $id);
            if ($u === null) {
                throw new RuntimeException('Utilisateur introuvable.');
            }
            if ($id === $moi || est_admin($u)) {
                throw new RuntimeException('Un compte administrateur ne peut pas être supprimé ici.');
            }
            $st = $pdo->prepare("UPDATE UTILISATEUR SET
                nom_utilisateur = 'ANONYME', prenom_utilisateur = 'ANONYME',
                email_utilisateur = CONCAT('anonyme_', id_utilisateur, '@anonyme.invalid'),
                mot_de_passe_hash = 'ANONYMISE',
                date_naissance = MAKEDATE(YEAR(date_naissance), 1),
                genre = NULL, contraintes_specifiques = NULL,
                compte_actif = :a, consentement_rgpd = :c, date_consentement_rgpd = NULL
                WHERE id_utilisateur = :id");
            $st->execute(['a' => VAL_NON, 'c' => VAL_NON, 'id' => $id]);
            flash('ok', 'Compte anonymisé et désactivé. Ses participations sont conservées sous forme anonyme.');

        } else {
            throw new RuntimeException('Action inconnue.');
        }
    } catch (RuntimeException $e) {
        flash('erreur', $e->getMessage());
    } catch (PDOException $e) {
        error_log('utilisateurs.php : ' . $e->getMessage());
        if ($e->getCode() === '22001') {
            flash('erreur', 'La colonne mot_de_passe_hash est trop courte (VARCHAR(50)). Passez-la en VARCHAR(255).');
        } else {
            flash('erreur', 'Erreur de base de données : l’opération a été annulée.');
        }
    }
    header('Location: ' . lien());
    exit;
}

// ---------------------------------------------------------------- Liste (GET)

$roles = roles_connus($pdo);
$q       = trim((string) ($_GET['q'] ?? ''));
$fRole   = (string) ($_GET['role'] ?? '');
$fStatut = (string) ($_GET['statut'] ?? '');
$page    = max(1, (int) ($_GET['page'] ?? 1));

$where = [];
$params = [];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(nom_utilisateur LIKE :q1 OR prenom_utilisateur LIKE :q2 OR email_utilisateur LIKE :q3)';
    $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
}
if ($fRole !== '' && array_key_exists($fRole, $roles)) {
    $where[] = 'LOWER(role_utilisateur) = LOWER(:role)';
    $params['role'] = $fRole;
}
if ($fStatut === 'actif') {
    $where[] = 'COALESCE(' . SQL_ACTIF . ', 0) = 1';
} elseif ($fStatut === 'inactif') {
    $where[] = 'COALESCE(' . SQL_ACTIF . ', 0) = 0';
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM UTILISATEUR $sqlWhere");
$st->execute($params);
$total = (int) $st->fetchColumn();
$nbPages = max(1, (int) ceil($total / PAR_PAGE));
$page = min($page, $nbPages);

$st = $pdo->prepare('SELECT ' . COLONNES . " FROM UTILISATEUR $sqlWhere
    ORDER BY nom_utilisateur, prenom_utilisateur LIMIT :lim OFFSET :off");
foreach ($params as $k => $v) {
    $st->bindValue(':' . $k, $v);
}
$st->bindValue(':lim', PAR_PAGE, PDO::PARAM_INT);
$st->bindValue(':off', ($page - 1) * PAR_PAGE, PDO::PARAM_INT);
$st->execute();
$utilisateurs = $st->fetchAll();

// Utilisateur affiché dans le panneau de détail
$sel = null;
$idSel = (string) ($_GET['id'] ?? '');
if ($idSel !== '') {
    $sel = trouver($pdo, $idSel);
}
if ($sel === null && $utilisateurs) {
    $sel = $utilisateurs[0];
}
$labos = [];
if ($sel !== null) {
    $st = $pdo->prepare('SELECT DISTINCT l.nom_labo FROM COMPOSER_ c
        JOIN EQUIPE e ON e.id_equipe = c.id_equipe
        JOIN LABORATOIRE_ l ON l.id_labo = e.id_labo
        WHERE c.id_utilisateur = :id ORDER BY l.nom_labo');
    $st->execute(['id' => $sel['id_utilisateur']]);
    $labos = $st->fetchAll(PDO::FETCH_COLUMN);
}

$titre = 'Utilisateurs';
$css = ['/SAE3.01-1/Css/utilisateurs.css', '/SAE3.01-1/Css/admin-ajouts.css'];
$mainClass = 'contenu';
$actif = '';
require __DIR__ . '/Header.php';
?>
      <nav class="fil" aria-label="Fil d’Ariane">
        <a href="TableauDeBord.php">Tableau de bord</a><span aria-hidden="true">›</span><strong aria-current="page">Utilisateurs</strong>
      </nav>

      <?php include __DIR__ . '/theme.php'; ?>

      <a class="retour" href="TableauDeBord.php">Retour</a>

      <div class="titre">
        <h1>Utilisateurs</h1>
        <p class="sous-titre">Gérer les comptes et les rôles</p>
      </div>

      <?= flash_afficher() ?>

      <section class="liste-utilisateurs">
        <form class="filtres" method="get" action="">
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
                $protege  = $u['id_utilisateur'] === $moi || est_admin($u);
                $nomComplet = trim($u['prenom_utilisateur'] . ' ' . $u['nom_utilisateur']);
            ?>
              <tr<?= $estSel ? ' class="selectionnee"' : '' ?> data-href="<?= h(lien(['id' => $u['id_utilisateur']])) ?>">
                <th scope="row"><span class="nom"><?= h($nomComplet) ?></span><span class="mail"><?= h($u['email_utilisateur']) ?></span></th>
                <td><?= h(libelle_role($u['role_utilisateur'])) ?></td>
                <td><span class="statut"><span class="pastille<?= est_actif($u['compte_actif']) ? '' : ' inactif' ?>"></span><?= est_actif($u['compte_actif']) ? 'Actif' : 'Inactif' ?></span></td>
                <td><?= h(date_fr($u['date_creation_compte'])) ?></td>
                <td><div class="actions">
                  <a class="bouton-mini" href="<?= h(lien(['id' => $u['id_utilisateur']])) ?>">Modifier</a>
                  <button class="bouton-mini" type="button" data-suppr="<?= h($u['id_utilisateur']) ?>" data-nom="<?= h($nomComplet) ?>"<?= $protege ? ' disabled' : '' ?>>Supprimer</button>
                </div></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="pagination">
          <p><?php if ($total > 0): ?>Affichage <?= ($page - 1) * PAR_PAGE + 1 ?>–<?= min($page * PAR_PAGE, $total) ?> sur <?= $total ?> compte<?= $total > 1 ? 's' : '' ?><?php else: ?>Aucun compte<?php endif; ?></p>
          <div class="pages">
            <?php if ($page > 1): ?><a class="bouton-page" href="<?= h(lien(['page' => $page - 1])) ?>">Précédent</a><?php endif; ?>
            <?php for ($i = max(1, $page - 2); $i <= min($nbPages, $page + 2); $i++): ?>
              <a class="bouton-page<?= $i === $page ? ' actif' : '' ?>" href="<?= h(lien(['page' => $i])) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $nbPages): ?><a class="bouton-page" href="<?= h(lien(['page' => $page + 1])) ?>">Suivant</a><?php endif; ?>
          </div>
        </div>
      </section>

      <aside class="detail" aria-label="Détail de l’utilisateur">
      <?php if ($sel === null): ?>
        <h2>Aucun utilisateur</h2>
      <?php else:
          $selSoi = $sel['id_utilisateur'] === $moi;
          $selProtege = $selSoi || est_admin($sel);
          $selNom = trim($sel['prenom_utilisateur'] . ' ' . $sel['nom_utilisateur']);
      ?>
        <h2><?= h($selNom) ?></h2>
        <p class="detail-mail"><?= h($sel['email_utilisateur']) ?></p>

        <form class="detail-contenu" method="post" action="">
          <?= csrf_champ() ?>
          <input type="hidden" name="action" value="modifier">
          <input type="hidden" name="id" value="<?= h($sel['id_utilisateur']) ?>">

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
            <span class="libelle-detail"><strong>Laboratoire</strong></span>
            <p class="detail-mail"><?= $labos ? h(implode(', ', $labos)) : 'Aucun rattachement' ?></p>
          </div>

          <p class="detail-mail">Compte créé le <?= h(date_fr($sel['date_creation_compte'])) ?></p>
          <?php if ($selSoi): ?>
            <p class="detail-mail">Vous ne pouvez pas modifier votre propre compte ici.</p>
          <?php endif; ?>

          <button class="bouton bouton-plein bouton-large" type="submit"<?= $selSoi ? ' disabled' : '' ?>>Enregistrer les modifications</button>
        </form>

        <div class="detail-contenu" style="margin-top:18px">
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
          <p>Le compte de <strong id="suppr-nom"></strong> sera <strong>anonymisé et désactivé</strong>. Cette action est irréversible. Ses participations sont conservées sous forme anonyme.</p>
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
        document.getElementById('dlg-suppr').showModal();
      }));
    document.querySelectorAll('#tableau tbody tr[data-href]').forEach(tr =>
      tr.addEventListener('click', e => {
        if (e.target.closest('button, a')) return;
        window.location.href = tr.dataset.href;
      }));
  </script>
<?php $scripts = ob_get_clean(); ?>
<?php require __DIR__ . '/footer.php'; ?>
