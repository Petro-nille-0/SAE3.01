<?php
declare(strict_types=1);

/** Modèles globaux d'expérimentations (table MODELE_EXPERIMENTATION). */
final class ModeleExperimentation
{
    public const PAR_PAGE = 10;
    public const STATUTS = ['brouillon' => 'Brouillon', 'publie' => 'Publié', 'archive' => 'Archivé'];

    private const SELECT = 'SELECT m.id_modele, m.nom_modele, m.description_modele, m.duree_session_defaut, m.nb_session_defaut, m.statut_modele,
            (SELECT COUNT(*) FROM EXPERIMENTATION e WHERE e.id_modele = m.id_modele) AS nb_utilisations
        FROM MODELE_EXPERIMENTATION m';

    public static function minutes(?string $time): int
    {
        $p = explode(':', (string) $time);
        return ((int) ($p[0] ?? 0)) * 60 + (int) ($p[1] ?? 0);
    }

    private static function enTime(int $min): string
    {
        return sprintf('%02d:%02d:00', intdiv($min, 60), $min % 60);
    }

    public static function vide(): array
    {
        return ['id_modele' => '', 'nom_modele' => '', 'description_modele' => '', 'duree_session_defaut' => '00:30:00',
            'nb_session_defaut' => 1, 'statut_modele' => 'brouillon', 'nb_utilisations' => 0];
    }

    public static function trouver(string $id): ?array
    {
        $st = Database::pdo()->prepare(self::SELECT . ' WHERE m.id_modele = :i');
        $st->execute(['i' => $id]);
        $m = $st->fetch();
        return $m === false ? null : $m;
    }

    /** @return array{lignes:array,total:int,nbPages:int,page:int} */
    public static function lister(string $q, string $statut, int $page): array
    {
        $where = []; $params = [];
        if ($q !== '') {
            $where[] = '(m.nom_modele LIKE :q1 OR m.description_modele LIKE :q2)';
            $params['q1'] = $params['q2'] = '%' . addcslashes($q, '%_\\') . '%';
        }
        if (isset(self::STATUTS[$statut])) {
            $where[] = 'm.statut_modele = :s';
            $params['s'] = $statut;
        }
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $total = Database::compter("SELECT COUNT(*) FROM MODELE_EXPERIMENTATION m $sqlWhere", $params);
        $nbPages = max(1, (int) ceil($total / self::PAR_PAGE));
        $page = min(max(1, $page), $nbPages);
        $st = Database::pdo()->prepare(self::SELECT . " $sqlWhere ORDER BY m.id_modele LIMIT :lim OFFSET :off");
        foreach ($params as $k => $v) {
            $st->bindValue(':' . $k, $v);
        }
        $st->bindValue(':lim', self::PAR_PAGE, PDO::PARAM_INT);
        $st->bindValue(':off', ($page - 1) * self::PAR_PAGE, PDO::PARAM_INT);
        $st->execute();
        return ['lignes' => $st->fetchAll(), 'total' => $total, 'nbPages' => $nbPages, 'page' => $page];
    }

    /** Prochain identifiant « MODxx » (MOD11, MOD12…). */
    private static function prochainId(): string
    {
        $max = Database::compter("SELECT COALESCE(MAX(CAST(SUBSTRING(id_modele, 4) AS UNSIGNED)), 0) FROM MODELE_EXPERIMENTATION WHERE id_modele REGEXP '^MOD[0-9]+$'");
        return 'MOD' . str_pad((string) ($max + 1), 2, '0', STR_PAD_LEFT);
    }

    /** Crée (id vide) ou modifie un modèle. Retourne ['id'=>..., 'nom'=>..., 'cree'=>bool]. */
    public static function enregistrer(string $id, array $post): array
    {
        $nom = trim((string) ($post['nom'] ?? ''));
        $desc = trim((string) ($post['description'] ?? ''));
        $sessions = (string) ($post['sessions'] ?? '');
        $duree = (string) ($post['duree'] ?? '');
        $statut = (string) ($post['statut'] ?? 'brouillon');
        if ($nom === '' || mb_strlen($nom) > 50 || mb_strlen($desc) > 50) {
            throw new RuntimeException('Le nom est obligatoire (50 caractères max, description 50 max).');
        }
        if (!ctype_digit($sessions) || (int) $sessions < 1 || (int) $sessions > 100 || !ctype_digit($duree) || (int) $duree < 5 || (int) $duree > 600) {
            throw new RuntimeException('Sessions : 1 à 100. Durée : 5 à 600 minutes.');
        }
        if (!isset(self::STATUTS[$statut])) {
            throw new RuntimeException('Statut invalide.');
        }
        $v = ['nom' => $nom, 'd' => $desc === '' ? null : $desc, 'du' => self::enTime((int) $duree), 'ns' => (int) $sessions, 's' => $statut];
        $pdo = Database::pdo();
        if ($id !== '') {
            if (self::trouver($id) === null) {
                throw new RuntimeException('Modèle introuvable.');
            }
            $pdo->prepare('UPDATE MODELE_EXPERIMENTATION SET nom_modele=:nom, description_modele=:d, duree_session_defaut=:du,
                nb_session_defaut=:ns, statut_modele=:s WHERE id_modele=:id')->execute($v + ['id' => $id]);
            return ['id' => $id, 'nom' => $nom, 'cree' => false];
        }
        $id = self::prochainId();
        $pdo->prepare('INSERT INTO MODELE_EXPERIMENTATION (id_modele, nom_modele, description_modele, duree_session_defaut, nb_session_defaut, statut_modele)
            VALUES (:id, :nom, :d, :du, :ns, :s)')->execute($v + ['id' => $id]);
        return ['id' => $id, 'nom' => $nom, 'cree' => true];
    }

    /** @return array{id:string,nom:string} le nouveau modèle (copie en brouillon) */
    public static function dupliquer(string $id): array
    {
        $m = self::trouver($id);
        if ($m === null) {
            throw new RuntimeException('Modèle introuvable.');
        }
        $nouvelId = self::prochainId();
        Database::pdo()->prepare("INSERT INTO MODELE_EXPERIMENTATION (id_modele, nom_modele, description_modele, duree_session_defaut, nb_session_defaut, statut_modele)
            SELECT :nid, CONCAT(LEFT(nom_modele, 40), ' (copie)'), description_modele, duree_session_defaut, nb_session_defaut, 'brouillon'
            FROM MODELE_EXPERIMENTATION WHERE id_modele = :i")->execute(['nid' => $nouvelId, 'i' => $id]);
        return ['id' => $nouvelId, 'nom' => (string) $m['nom_modele']];
    }

    /** Archive un modèle, ou le restaure en brouillon. Retourne son nom. */
    public static function changerStatut(string $id, string $statut): string
    {
        $m = self::trouver($id);
        if ($m === null) {
            throw new RuntimeException('Modèle introuvable.');
        }
        Database::pdo()->prepare('UPDATE MODELE_EXPERIMENTATION SET statut_modele = :s WHERE id_modele = :i')->execute(['s' => $statut, 'i' => $id]);
        return (string) $m['nom_modele'];
    }

    /** Supprime un modèle inutilisé. Retourne son nom. */
    public static function supprimer(string $id): string
    {
        $m = self::trouver($id);
        if ($m === null) {
            throw new RuntimeException('Modèle introuvable.');
        }
        if ((int) $m['nb_utilisations'] > 0) {
            throw new RuntimeException('Ce modèle est utilisé par ' . (int) $m['nb_utilisations'] . ' expérimentation(s) : archivez-le plutôt.');
        }
        Database::pdo()->prepare('DELETE FROM MODELE_EXPERIMENTATION WHERE id_modele = :i')->execute(['i' => $id]);
        return (string) $m['nom_modele'];
    }
}
