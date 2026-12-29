<?php
declare(strict_types=1);

/**
 * Comptes utilisateurs (table UTILISATEUR et tables liées).
 * Les règles métier (garde-fous, validation) sont ici ; les méthodes lèvent RuntimeException avec un message
 * lisible, que le contrôleur affiche à l'administrateur.
 */
final class Utilisateur
{
    public const PAR_PAGE = 10;
    public const COLONNES = 'id_utilisateur, nom_utilisateur, prenom_utilisateur, email_utilisateur, role_utilisateur, compte_actif, date_creation_compte,
        date_naissance, genre, contraintes_specifiques, consentement_rgpd, date_consentement_rgpd';
    public const GENRES = ['M' => 'Homme', 'F' => 'Femme', 'A' => 'Autre'];

    // ------------------------------------------------------------------ lecture

    public static function trouver(string $id): ?array
    {
        $st = Database::pdo()->prepare('SELECT ' . self::COLONNES . ' FROM UTILISATEUR WHERE id_utilisateur = :id');
        $st->execute(['id' => $id]);
        $u = $st->fetch();
        return $u === false ? null : $u;
    }

    /** Compte pour la connexion : par courriel OU par identifiant (U05). Inclut le hash du mot de passe. */
    public static function trouverPourConnexion(string $identifiant): ?array
    {
        $st = Database::pdo()->prepare('SELECT id_utilisateur, prenom_utilisateur, email_utilisateur, mot_de_passe_hash, role_utilisateur, compte_actif
            FROM UTILISATEUR WHERE LOWER(email_utilisateur) = LOWER(:i) OR id_utilisateur = :i2');
        $st->execute(['i' => $identifiant, 'i2' => $identifiant]);
        $u = $st->fetch();
        return $u === false ? null : $u;
    }

    public static function estAdmin(array $u): bool
    {
        return strtolower((string) $u['role_utilisateur']) === strtolower(ROLE_ADMIN);
    }

    /** Rôles proposés : ceux de ROLE_APP + ceux déjà présents sur des comptes (au cas où). */
    public static function rolesConnus(): array
    {
        $roles = Role::tous();
        $cles = array_map('strtolower', array_keys($roles));
        foreach (Database::pdo()->query('SELECT DISTINCT role_utilisateur FROM UTILISATEUR WHERE role_utilisateur IS NOT NULL') as $l) {
            $v = (string) $l['role_utilisateur'];
            if ($v !== '' && !in_array(strtolower($v), $cles, true)) {
                $roles[$v] = $v;
                $cles[] = strtolower($v);
            }
        }
        return $roles;
    }

    /** @return array{lignes:array,total:int,nbPages:int,page:int} */
    public static function lister(string $q, string $role, string $statut, int $page, array $roles): array
    {
        $where = []; $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(nom_utilisateur LIKE :q1 OR prenom_utilisateur LIKE :q2 OR email_utilisateur LIKE :q3)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        if ($role !== '' && array_key_exists($role, $roles)) {
            $where[] = 'LOWER(role_utilisateur) = LOWER(:role)';
            $params['role'] = $role;
        }
        if ($statut === 'actif') {
            $where[] = 'COALESCE(' . SQL_ACTIF . ', 0) = 1';
        } elseif ($statut === 'inactif') {
            $where[] = 'COALESCE(' . SQL_ACTIF . ', 0) = 0';
        }
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $total = Database::compter("SELECT COUNT(*) FROM UTILISATEUR $sqlWhere", $params);
        $nbPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min(max(1, $page), $nbPages);

        $st = Database::pdo()->prepare('SELECT ' . self::COLONNES . " FROM UTILISATEUR $sqlWhere
            ORDER BY nom_utilisateur, prenom_utilisateur LIMIT :lim OFFSET :off");
        foreach ($params as $k => $v) {
            $st->bindValue(':' . $k, $v);
        }
        $st->bindValue(':lim', self::PAR_PAGE, PDO::PARAM_INT);
        $st->bindValue(':off', ($page - 1) * self::PAR_PAGE, PDO::PARAM_INT);
        $st->execute();
        return ['lignes' => $st->fetchAll(), 'total' => $total, 'nbPages' => $nbPages, 'page' => $page];
    }

    public static function laboratoires(string $id): array
    {
        $st = Database::pdo()->prepare('SELECT DISTINCT l.nom_labo FROM COMPOSER_ c
            JOIN EQUIPE e ON e.id_equipe = c.id_equipe
            JOIN LABORATOIRE_ l ON l.id_labo = e.id_labo
            WHERE c.id_utilisateur = :id ORDER BY l.nom_labo');
        $st->execute(['id' => $id]);
        return $st->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Comptes pouvant reprendre les créneaux/documents d'un compte supprimé (actifs, non participants, non anonymisés). */
    public static function heritiersPossibles(): array
    {
        return Database::pdo()->query("SELECT id_utilisateur, prenom_utilisateur, nom_utilisateur, role_utilisateur FROM UTILISATEUR
            WHERE LOWER(COALESCE(role_utilisateur, '')) <> 'participant' AND " . SQL_ACTIF . " = 1
              AND email_utilisateur NOT LIKE '%@" . DOMAINE_ANONYME . "' ORDER BY nom_utilisateur, prenom_utilisateur")->fetchAll();
    }

    private static function autresAdminsActifs(string $id): int
    {
        return Database::compter('SELECT COUNT(*) FROM UTILISATEUR
            WHERE LOWER(role_utilisateur) = LOWER(:a) AND COALESCE(' . SQL_ACTIF . ', 0) = 1 AND id_utilisateur <> :id', ['a' => ROLE_ADMIN, 'id' => $id]);
    }

    private static function courrielPris(string $email, ?string $sauf = null): bool
    {
        return Database::compter('SELECT COUNT(*) FROM UTILISATEUR WHERE LOWER(email_utilisateur) = LOWER(:e) AND id_utilisateur <> :id',
            ['e' => $email, 'id' => $sauf ?? '']) > 0;
    }

    /** Prochain identifiant « Uxx » dans la continuité de l'existant (U21, U22…). */
    private static function prochainId(): string
    {
        $max = Database::compter("SELECT COALESCE(MAX(CAST(SUBSTRING(id_utilisateur, 2) AS UNSIGNED)), 0)
            FROM UTILISATEUR WHERE id_utilisateur REGEXP '^U[0-9]+$'");
        return 'U' . str_pad((string) ($max + 1), 2, '0', STR_PAD_LEFT);
    }

    public static function motDePasseProvisoire(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $mdp = '';
        for ($i = 0; $i < 12; $i++) {
            $mdp .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $mdp;
    }

    // ------------------------------------------------------------------ validation

    /** Lit et valide les champs de profil du formulaire (naissance, genre, contraintes, consentement, langues). */
    private static function lireProfil(array $post): array
    {
        $dn = trim((string) ($post['date_naissance'] ?? ''));
        if ($dn !== '') {
            $d = DateTime::createFromFormat('!Y-m-d', $dn);
            if (!$d || $d->format('Y-m-d') !== $dn || $d > new DateTime('today') || (int) $d->format('Y') < 1900) {
                throw new RuntimeException('Date de naissance invalide.');
            }
        }
        $genre = (string) ($post['genre'] ?? '');
        if ($genre !== '' && !isset(self::GENRES[$genre])) {
            throw new RuntimeException('Genre invalide.');
        }
        $contraintes = trim((string) ($post['contraintes'] ?? ''));
        if (mb_strlen($contraintes) > 50) {
            throw new RuntimeException('Contraintes spécifiques : 50 caractères maximum.');
        }
        $ids = array_column(Langue::toutes(), 'id_langue');
        $langues = [];
        foreach ((array) ($post['langue'] ?? []) as $idLangue => $coche) {
            if (in_array((string) $idLangue, $ids, true)) {
                $niv = (string) ($post['niveau'][$idLangue] ?? '');
                $langues[(string) $idLangue] = isset(Langue::NIVEAUX[$niv]) ? $niv : null;
            }
        }
        return [
            'naissance'   => $dn === '' ? null : $dn,
            'genre'       => $genre === '' ? null : $genre,
            'contraintes' => $contraintes === '' ? null : $contraintes,
            'consentement' => isset($post['consentement']),
            'langues'     => $langues,
        ];
    }

    // ------------------------------------------------------------------ écriture

    /** @return array{id:string,mdp:string,role:string} */
    public static function creer(array $post): array
    {
        $prenom = trim((string) ($post['prenom'] ?? ''));
        $nom    = trim((string) ($post['nom'] ?? ''));
        $email  = trim((string) ($post['email'] ?? ''));
        $role   = (string) ($post['role'] ?? '');
        if ($prenom === '' || $nom === '' || $email === '') {
            throw new RuntimeException('Prénom, nom et courriel sont obligatoires.');
        }
        if (strlen($prenom) > 50 || strlen($nom) > 50 || strlen($email) > 50) {
            throw new RuntimeException('Les champs sont limités à 50 caractères.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Adresse de courriel invalide.');
        }
        if (!array_key_exists($role, self::rolesConnus())) {
            throw new RuntimeException('Rôle invalide.');
        }
        if (self::courrielPris($email)) {
            throw new RuntimeException('Un compte existe déjà avec ce courriel.');
        }
        $profil = self::lireProfil($post);
        $mdp = self::motDePasseProvisoire();

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('INSERT INTO UTILISATEUR
                (id_utilisateur, nom_utilisateur, prenom_utilisateur, email_utilisateur, mot_de_passe_hash,
                 role_utilisateur, date_creation_compte, compte_actif, date_naissance, genre, contraintes_specifiques,
                 consentement_rgpd, date_consentement_rgpd)
                VALUES (:id, :nom, :prenom, :email, :hash, :role, CURDATE(), :actif, :dn, :genre, :contr, :consent, :dconsent)');
            // Identifiant séquentiel ; on réessaie si deux créations simultanées prennent le même
            for ($essai = 0; ; $essai++) {
                try {
                    $id = self::prochainId();
                    $st->execute([
                        'id' => $id, 'nom' => $nom, 'prenom' => $prenom, 'email' => $email,
                        'hash' => password_hash($mdp, PASSWORD_DEFAULT), 'role' => $role, 'actif' => VAL_OUI,
                        'dn' => $profil['naissance'], 'genre' => $profil['genre'], 'contr' => $profil['contraintes'],
                        'consent' => $profil['consentement'] ? VAL_OUI : VAL_NON,
                        'dconsent' => $profil['consentement'] ? date('Y-m-d') : null,
                    ]);
                    break;
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000' || $essai >= 3) {
                        throw $e;
                    }
                }
            }
            Langue::enregistrer($id, $profil['langues']);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return ['id' => $id, 'mdp' => $mdp, 'role' => $role];
    }

    /** @return array{roleModifie:bool,actif:bool,role:string} */
    public static function modifier(string $id, array $post, string $acteurId): array
    {
        $u = self::trouver($id);
        if ($u === null) {
            throw new RuntimeException('Utilisateur introuvable.');
        }
        if (est_anonymise($u['email_utilisateur'])) {
            throw new RuntimeException('Ce compte est anonymisé : il ne peut plus être modifié.');
        }
        $role   = (string) ($post['role'] ?? '');
        $actif  = (($post['actif'] ?? '1') === '1');
        $prenom = trim((string) ($post['prenom'] ?? $u['prenom_utilisateur']));
        $nom    = trim((string) ($post['nom'] ?? $u['nom_utilisateur']));
        $email  = trim((string) ($post['email'] ?? $u['email_utilisateur']));
        if (!array_key_exists($role, self::rolesConnus())) {
            throw new RuntimeException('Rôle invalide.');
        }
        if ($prenom === '' || $nom === '' || strlen($prenom) > 50 || strlen($nom) > 50 || strlen($email) > 50 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Prénom, nom (50 car. max) et courriel valide sont obligatoires.');
        }
        if (self::courrielPris($email, $id)) {
            throw new RuntimeException('Un autre compte utilise déjà ce courriel.');
        }
        $resteAdmin = strtolower($role) === strtolower(ROLE_ADMIN);
        if ($id === $acteurId && (!$resteAdmin || !$actif)) {
            throw new RuntimeException('Vous ne pouvez pas retirer votre propre rôle ni désactiver votre propre compte.');
        }
        if (self::estAdmin($u) && (!$resteAdmin || !$actif) && self::autresAdminsActifs($id) < 1) {
            throw new RuntimeException('Impossible : ce serait le dernier administrateur actif.');
        }
        $profil = self::lireProfil($post);
        $dejaConsent = est_actif((string) $u['consentement_rgpd']);
        $dateConsent = !$profil['consentement'] ? null : ($dejaConsent && $u['date_consentement_rgpd'] ? $u['date_consentement_rgpd'] : date('Y-m-d'));

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE UTILISATEUR SET role_utilisateur = :r, compte_actif = :a,
                prenom_utilisateur = :p, nom_utilisateur = :n, email_utilisateur = :e,
                date_naissance = :dn, genre = :g, contraintes_specifiques = :c,
                consentement_rgpd = :cs, date_consentement_rgpd = :dc WHERE id_utilisateur = :id')
                ->execute(['r' => $role, 'a' => $actif ? VAL_OUI : VAL_NON, 'p' => $prenom, 'n' => $nom, 'e' => $email,
                    'dn' => $profil['naissance'], 'g' => $profil['genre'], 'c' => $profil['contraintes'],
                    'cs' => $profil['consentement'] ? VAL_OUI : VAL_NON, 'dc' => $dateConsent, 'id' => $id]);
            Langue::enregistrer($id, $profil['langues']);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return ['roleModifie' => strtolower((string) $u['role_utilisateur']) !== strtolower($role), 'actif' => $actif, 'role' => $role];
    }

    /** Génère et enregistre un mot de passe provisoire. Retourne le mot de passe en clair (affiché une seule fois). */
    public static function reinitialiserMotDePasse(string $id, string $acteurId): string
    {
        $u = self::trouver($id);
        if ($u === null) {
            throw new RuntimeException('Utilisateur introuvable.');
        }
        if (est_anonymise($u['email_utilisateur'])) {
            throw new RuntimeException('Ce compte est anonymisé.');
        }
        if ($id === $acteurId) {
            throw new RuntimeException('Vous ne pouvez pas réinitialiser votre propre mot de passe ici.');
        }
        $mdp = self::motDePasseProvisoire();
        self::definirMotDePasse($id, $mdp);
        return $mdp;
    }

    public static function definirMotDePasse(string $id, string $mdp): bool
    {
        $st = Database::pdo()->prepare('UPDATE UTILISATEUR SET mot_de_passe_hash = :h WHERE id_utilisateur = :id');
        $st->execute(['h' => password_hash($mdp, PASSWORD_DEFAULT), 'id' => $id]);
        return $st->rowCount() > 0;
    }

    /**
     * SUPPRESSION DÉFINITIVE d'un compte et de toutes ses données personnelles :
     * inscriptions et rétributions associées, participations, langues, appartenances d'équipe,
     * historique de connexion (adresses IP) puis le compte lui-même. Irréversible.
     *
     * Si le compte possède des créneaux ou des documents (données qui concernent d'autres personnes : participants
     * inscrits…), ils ne sont jamais détruits : il faut désigner un compte « héritier » qui les reprend, sinon refus.
     *
     * @return array{creneaux:int,documents:int} nombre d'éléments transférés à l'héritier
     */
    public static function supprimer(string $id, ?string $heritier = null): array
    {
        $pdo = Database::pdo();
        $u = self::trouver($id);
        if ($u === null) {
            throw new RuntimeException('Utilisateur introuvable.');
        }
        if (self::estAdmin($u)) {
            throw new RuntimeException('Un compte administrateur ne peut pas être supprimé.');
        }

        $nbCreneaux = Database::compter('SELECT COUNT(*) FROM CRENEAU WHERE id_utilisateur = :id', ['id' => $id]);
        $nbDocuments = Database::compter('SELECT COUNT(*) FROM DOCUMENT WHERE id_utilisateur = :id', ['id' => $id]);
        $heritier = ($heritier === null || $heritier === '') ? null : $heritier;
        if (($nbCreneaux > 0 || $nbDocuments > 0) && $heritier === null) {
            throw new RuntimeException("Ce compte possède $nbCreneaux créneau(x) et $nbDocuments document(s) qui concernent d’autres personnes : choisissez le compte qui les reprend.");
        }
        if ($heritier !== null) {
            $h = self::trouver($heritier);
            if ($heritier === $id || !$h || strtolower((string) $h['role_utilisateur']) === 'participant'
                || !est_actif((string) $h['compte_actif']) || est_anonymise($h['email_utilisateur'])) {
                throw new RuntimeException('Compte de reprise invalide : choisissez un autre utilisateur actif (non participant).');
            }
        }

        $pdo->beginTransaction();
        try {
            if ($heritier !== null) {
                foreach (['CRENEAU', 'DOCUMENT'] as $table) {
                    $pdo->prepare("UPDATE $table SET id_utilisateur = :h WHERE id_utilisateur = :id")->execute(['h' => $heritier, 'id' => $id]);
                }
            }
            $q = $pdo->prepare('SELECT DISTINCT id_retribution FROM INSCRIPTION WHERE id_utilisateur = :id AND id_retribution IS NOT NULL');
            $q->execute(['id' => $id]);
            $retributions = $q->fetchAll(PDO::FETCH_COLUMN);

            $pdo->prepare('DELETE FROM INSCRIPTION WHERE id_utilisateur = :id')->execute(['id' => $id]);
            if ($retributions) {
                // on ne supprime que les rétributions qui ne servent plus à aucune inscription
                $ph = implode(',', array_fill(0, count($retributions), '?'));
                $pdo->prepare("DELETE FROM RETRIBUTION WHERE id_retribution IN ($ph)
                    AND NOT EXISTS (SELECT 1 FROM INSCRIPTION i WHERE i.id_retribution = RETRIBUTION.id_retribution)")
                    ->execute(array_values($retributions));
            }
            foreach (['PARTICIPER', 'PARLER', 'COMPOSER_'] as $table) {
                $pdo->prepare("DELETE FROM $table WHERE id_utilisateur = :id")->execute(['id' => $id]);
            }
            // Historique propre à la personne (connexions, adresses IP). Les actions faites PAR un administrateur restent tracées.
            try {
                $pdo->prepare("DELETE FROM JOURNAL WHERE id_utilisateur = :id AND type_evenement IN ('connexion', 'acces')")->execute(['id' => $id]);
            } catch (PDOException $e) {
                error_log('Suppression : journal non purgé (' . $e->getMessage() . ')');
            }
            $pdo->prepare('DELETE FROM UTILISATEUR WHERE id_utilisateur = :id AND LOWER(COALESCE(role_utilisateur, \'\')) <> LOWER(:admin)')
                ->execute(['id' => $id, 'admin' => ROLE_ADMIN]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return ['creneaux' => $heritier !== null ? $nbCreneaux : 0, 'documents' => $heritier !== null ? $nbDocuments : 0];
    }

    /**
     * Anonymise un compte : identité, naissance, genre, contraintes et langues effacées, compte désactivé,
     * identifiant conservé (les participations restent rattachées à un compte anonyme). Irréversible.
     */
    public static function anonymiser(string $id): bool
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('UPDATE UTILISATEUR
                SET nom_utilisateur = :n, prenom_utilisateur = :p, email_utilisateur = :e, mot_de_passe_hash = :h,
                    compte_actif = :a, consentement_rgpd = :c, date_consentement_rgpd = NULL,
                    date_naissance = NULL, genre = NULL, contraintes_specifiques = NULL
                WHERE id_utilisateur = :id AND LOWER(COALESCE(role_utilisateur, \'\')) <> LOWER(:admin)');
            $st->execute([
                'n' => 'Anonyme', 'p' => 'Anonyme', 'e' => 'anon-' . $id . '@' . DOMAINE_ANONYME,
                'h' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
                'a' => VAL_NON, 'c' => VAL_NON, 'id' => $id, 'admin' => ROLE_ADMIN,
            ]);
            $ok = $st->rowCount() > 0;
            if ($ok) {
                // langues parlées = donnée de profil : supprimée (les inscriptions, elles, restent)
                $pdo->prepare('DELETE FROM PARLER WHERE id_utilisateur = :id')->execute(['id' => $id]);
            }
            $pdo->commit();
            return $ok;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
