<?php
declare(strict_types=1);

/** Rôles (ROLE_APP), permissions (PERMISSION) et matrice rôle/permission (ROLE_PERMISSION). */
final class Role
{
    /** @return array<string,string> clé => libellé (repli : constante ROLES_LIBELLES si la table n'existe pas) */
    public static function tous(): array
    {
        $roles = [];
        try {
            foreach (Database::pdo()->query('SELECT cle_role, libelle FROM ROLE_APP ORDER BY systeme DESC, libelle') as $l) {
                $roles[(string) $l['cle_role']] = (string) $l['libelle'];
            }
        } catch (Throwable $e) {
            error_log('ROLE_APP illisible : ' . $e->getMessage());
        }
        return $roles ?: ROLES_LIBELLES;
    }

    /** Clés des rôles d'origine (non supprimables). */
    public static function systeme(): array
    {
        return Database::pdo()->query('SELECT cle_role FROM ROLE_APP WHERE systeme = 1')->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function permissions(): array
    {
        return Database::pdo()->query('SELECT code_permission, libelle, categorie FROM PERMISSION ORDER BY ordre, libelle')->fetchAll();
    }

    /** @return array<string,array<string,true>> [code_permission][cle_role] => true */
    public static function accordees(): array
    {
        $a = [];
        foreach (Database::pdo()->query('SELECT cle_role, code_permission FROM ROLE_PERMISSION') as $l) {
            $a[$l['code_permission']][$l['cle_role']] = true;
        }
        return $a;
    }

    /** Remplace la matrice (sauf le rôle administrateur, jamais modifiable). Retourne le nombre d'autorisations. */
    public static function enregistrerMatrice(array $perms): int
    {
        $pdo = Database::pdo();
        $roles = self::tous();
        $codes = $pdo->query('SELECT code_permission FROM PERMISSION')->fetchAll(PDO::FETCH_COLUMN);
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM ROLE_PERMISSION WHERE LOWER(cle_role) <> LOWER(:a)')->execute(['a' => ROLE_ADMIN]);
            $ins = $pdo->prepare('INSERT INTO ROLE_PERMISSION (cle_role, code_permission) VALUES (:r, :c)');
            $n = 0;
            foreach ($codes as $code) {
                foreach ((array) ($perms[$code] ?? []) as $role) {
                    if (is_string($role) && isset($roles[$role]) && strtolower($role) !== strtolower(ROLE_ADMIN)) {
                        $ins->execute(['r' => $role, 'c' => $code]);
                        $n++;
                    }
                }
            }
            $pdo->commit();
            return $n;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function creer(string $libelle): void
    {
        if ($libelle === '' || mb_strlen($libelle) > 60) {
            throw new RuntimeException('Le nom du rôle est obligatoire (60 caractères max).');
        }
        $cle = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '_', iconv('UTF-8', 'ASCII//TRANSLIT', $libelle) ?: $libelle), '_'));
        $cle = substr($cle, 0, 30);
        if ($cle === '' || isset(self::tous()[$cle])) {
            throw new RuntimeException('Un rôle équivalent existe déjà.');
        }
        Database::pdo()->prepare('INSERT INTO ROLE_APP (cle_role, libelle, systeme) VALUES (:c, :l, 0)')->execute(['c' => $cle, 'l' => $libelle]);
    }

    public static function supprimer(string $cle): void
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT systeme FROM ROLE_APP WHERE cle_role = :c');
        $st->execute(['c' => $cle]);
        $r = $st->fetch();
        if (!$r || (int) $r['systeme'] === 1) {
            throw new RuntimeException('Ce rôle ne peut pas être supprimé.');
        }
        if (Database::compter('SELECT COUNT(*) FROM UTILISATEUR WHERE LOWER(role_utilisateur) = LOWER(:c)', ['c' => $cle]) > 0) {
            throw new RuntimeException('Ce rôle est attribué à des utilisateurs : réaffectez-les d’abord.');
        }
        $pdo->prepare('DELETE FROM ROLE_APP WHERE cle_role = :c')->execute(['c' => $cle]);
    }

    /** Vrai si le rôle possède la permission (à utiliser dans les autres modules). L'administrateur a toutes les permissions. */
    public static function aPermission(string $role, string $code): bool
    {
        if (strtolower($role) === strtolower(ROLE_ADMIN)) {
            return true;
        }
        return Database::compter('SELECT COUNT(*) FROM ROLE_PERMISSION WHERE LOWER(cle_role) = LOWER(:r) AND code_permission = :c', ['r' => $role, 'c' => $code]) > 0;
    }
}
