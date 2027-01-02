<?php
declare(strict_types=1);

/** Journal d'activité (table JOURNAL) : écriture, filtres, lecture, export. */
final class Journal
{
    public const EVENEMENTS = [
        'connexion'       => 'Connexion',
        'compte'          => 'Compte',
        'role'            => 'Rôle',
        'experimentation' => 'Expérimentation',
        'parametre'       => 'Paramètre',
        'rgpd'            => 'RGPD',
        'acces'           => 'Accès',
        'notification'    => 'Notification',
    ];
    public const PERIODES = ['24h' => '1 DAY', '7j' => '7 DAY', '30j' => '30 DAY', 'tout' => null];
    public const PAR_PAGE = 20;

    public static function adresseIp(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    }

    /** Écrit une ligne. Ne casse jamais la page si la table n'existe pas. Retourne l'id (0 si échec). */
    public static function ecrire(string $type, string $action, bool $succes = true, ?string $idUtilisateur = null): int
    {
        try {
            $id = $idUtilisateur ?? Auth::idCourant();
            $st = Database::pdo()->prepare('INSERT INTO JOURNAL (id_utilisateur, type_evenement, action_journal, adresse_ip, resultat)
                                            VALUES (:u, :t, :a, :ip, :r)');
            $st->execute([
                'u' => $id, 't' => $type, 'a' => mb_substr($action, 0, 255),
                'ip' => self::adresseIp(), 'r' => $succes ? 'succes' : 'echec',
            ]);
            return (int) Database::pdo()->lastInsertId();
        } catch (Throwable $e) {
            error_log('Journal : ' . $e->getMessage());
            return 0;
        }
    }

    public static function terminer(int $idJournal): void
    {
        if ($idJournal <= 0) {
            return;
        }
        try {
            Database::pdo()->prepare('UPDATE JOURNAL SET date_fin = NOW() WHERE id_journal = :i AND date_fin IS NULL')->execute(['i' => $idJournal]);
        } catch (Throwable $e) {
            error_log('Journal : ' . $e->getMessage());
        }
    }

    /** Nombre d'échecs de connexion récents depuis une adresse IP (limitation des tentatives). */
    public static function echecsConnexionRecents(string $ip, int $minutes): int
    {
        try {
            return Database::compter("SELECT COUNT(*) FROM JOURNAL WHERE type_evenement = 'connexion' AND resultat = 'echec'
                AND adresse_ip = :ip AND date_debut >= DATE_SUB(NOW(), INTERVAL " . (int) $minutes . ' MINUTE)', ['ip' => $ip]);
        } catch (Throwable $e) {
            error_log('Journal : ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Construit la clause WHERE à partir de $_GET (liste blanche pour la période et l'événement).
     * @return array{0:string,1:array,2:array} [WHERE, paramètres, filtres normalisés]
     */
    public static function filtres(array $src): array
    {
        $per = isset($src['periode']) && is_string($src['periode']) && array_key_exists($src['periode'], self::PERIODES) ? $src['periode'] : '7j';
        $ev  = isset($src['evenement']) && is_string($src['evenement']) && isset(self::EVENEMENTS[$src['evenement']]) ? $src['evenement'] : '';
        $act = isset($src['acteur']) && is_string($src['acteur']) ? trim($src['acteur']) : '';
        $q   = isset($src['q']) && is_string($src['q']) ? trim($src['q']) : '';

        $where = []; $p = [];
        if (self::PERIODES[$per] !== null) {
            $where[] = 'j.date_debut >= DATE_SUB(NOW(), INTERVAL ' . self::PERIODES[$per] . ')';
        }
        if ($ev !== '') { $where[] = 'j.type_evenement = :ev'; $p['ev'] = $ev; }
        if ($act !== '') { $where[] = 'j.id_utilisateur = :act'; $p['act'] = $act; }
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(u.prenom_utilisateur LIKE :q1 OR u.nom_utilisateur LIKE :q2 OR j.adresse_ip LIKE :q3 OR j.id_utilisateur LIKE :q4 OR j.action_journal LIKE :q5)';
            $p += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like];
        }
        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $p, ['periode' => $per, 'evenement' => $ev, 'acteur' => $act, 'q' => $q]];
    }

    private const FROM = 'FROM JOURNAL j LEFT JOIN UTILISATEUR u ON u.id_utilisateur = j.id_utilisateur';
    private const COLONNES = 'j.date_debut, j.date_fin, j.id_utilisateur, u.prenom_utilisateur, u.nom_utilisateur, j.adresse_ip, j.action_journal, j.resultat';

    public static function compter(string $where, array $params): int
    {
        return Database::compter('SELECT COUNT(*) ' . self::FROM . " $where", $params);
    }

    public static function lister(string $where, array $params, int $page): array
    {
        $st = Database::pdo()->prepare('SELECT ' . self::COLONNES . ' ' . self::FROM . " $where ORDER BY j.date_debut DESC, j.id_journal DESC LIMIT :lim OFFSET :off");
        foreach ($params as $k => $v) {
            $st->bindValue(':' . $k, $v);
        }
        $st->bindValue(':lim', self::PAR_PAGE, PDO::PARAM_INT);
        $st->bindValue(':off', ($page - 1) * self::PAR_PAGE, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    /** Toutes les lignes correspondant aux filtres (export CSV) : curseur, jamais tout en mémoire. */
    public static function exporter(string $where, array $params): PDOStatement
    {
        $st = Database::pdo()->prepare('SELECT ' . self::COLONNES . ' ' . self::FROM . " $where ORDER BY j.date_debut DESC, j.id_journal DESC");
        $st->execute($params);
        return $st;
    }

    public static function acteurs(): array
    {
        return Database::pdo()->query('SELECT DISTINCT j.id_utilisateur, u.prenom_utilisateur, u.nom_utilisateur
            FROM JOURNAL j LEFT JOIN UTILISATEUR u ON u.id_utilisateur = j.id_utilisateur
            WHERE j.id_utilisateur IS NOT NULL ORDER BY u.nom_utilisateur, u.prenom_utilisateur LIMIT 300')->fetchAll();
    }

    public static function recents(int $n = 5): array
    {
        return Database::pdo()->query('SELECT j.date_debut, j.action_journal, j.resultat, j.id_utilisateur, u.prenom_utilisateur, u.nom_utilisateur
            FROM JOURNAL j LEFT JOIN UTILISATEUR u ON u.id_utilisateur = j.id_utilisateur
            ORDER BY j.date_debut DESC, j.id_journal DESC LIMIT ' . (int) $n)->fetchAll();
    }

    public static function utilisateursActifs(int $minutes): int
    {
        return Database::compter("SELECT COUNT(DISTINCT id_utilisateur) FROM JOURNAL
            WHERE id_utilisateur IS NOT NULL AND resultat = 'succes' AND date_debut >= DATE_SUB(NOW(), INTERVAL " . (int) $minutes . ' MINUTE)');
    }

    public static function echecsConnexion24h(): int
    {
        return Database::compter("SELECT COUNT(*) FROM JOURNAL WHERE type_evenement = 'connexion' AND resultat = 'echec' AND date_debut >= DATE_SUB(NOW(), INTERVAL 1 DAY)");
    }
}
