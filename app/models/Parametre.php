<?php
declare(strict_types=1);

/** Paramètres de l'application (table PARAMETRE) et libellés d'interface (table LIBELLE). */
final class Parametre
{
    private static ?array $cache = null;
    private static ?array $libelles = null;

    private static function charger(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                foreach (Database::pdo()->query('SELECT cle, valeur FROM PARAMETRE') as $l) {
                    self::$cache[(string) $l['cle']] = (string) $l['valeur'];
                }
            } catch (Throwable $e) {
                error_log('PARAMETRE illisible : ' . $e->getMessage());
            }
        }
        return self::$cache;
    }

    public static function get(string $cle): string
    {
        return self::charger()[$cle] ?? (PARAMETRES_DEFAUT[$cle] ?? '');
    }

    public static function bool(string $cle): bool
    {
        return self::get($cle) === '1';
    }

    public static function int(string $cle): int
    {
        return (int) self::get($cle);
    }

    public static function definir(string $cle, string $valeur): void
    {
        $st = Database::pdo()->prepare('INSERT INTO PARAMETRE (cle, valeur) VALUES (:c, :v) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)');
        $st->execute(['c' => $cle, 'v' => $valeur]);
        self::charger();
        self::$cache[$cle] = $valeur;
    }

    // ---- libellés personnalisables de l'interface ----

    /** Libellé affiché : personnalisé s'il existe, sinon la valeur par défaut fournie (à utiliser dans les autres modules). */
    public static function libelle(string $cle, string $defaut = ''): string
    {
        if (self::$libelles === null) {
            self::$libelles = [];
            try {
                foreach (Database::pdo()->query('SELECT cle, COALESCE(personnalise, defaut) AS v FROM LIBELLE') as $l) {
                    self::$libelles[(string) $l['cle']] = (string) $l['v'];
                }
            } catch (Throwable $e) {
                error_log('LIBELLE illisible : ' . $e->getMessage());
            }
        }
        return self::$libelles[$cle] ?? $defaut;
    }

    public static function libelles(): array
    {
        return Database::pdo()->query('SELECT cle, defaut, personnalise FROM LIBELLE ORDER BY cle')->fetchAll();
    }

    public static function personnaliserLibelle(string $cle, ?string $valeur): void
    {
        Database::pdo()->prepare('UPDATE LIBELLE SET personnalise = :p WHERE cle = :c')->execute(['p' => $valeur, 'c' => $cle]);
    }

    /** @throws PDOException code 23000 si la clé existe déjà */
    public static function ajouterLibelle(string $cle, string $defaut): void
    {
        Database::pdo()->prepare('INSERT INTO LIBELLE (cle, defaut) VALUES (:c, :d)')->execute(['c' => $cle, 'd' => $defaut]);
    }
}
