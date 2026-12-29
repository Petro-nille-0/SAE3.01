<?php
declare(strict_types=1);

/** Langues (table LANGUE) et langues parlées par un utilisateur (table PARLER). */
final class Langue
{
    public const NIVEAUX = ['natif' => 'Natif', 'C2' => 'C2', 'C1' => 'C1', 'B2' => 'B2', 'B1' => 'B1', 'A2' => 'A2', 'A1' => 'A1'];

    public static function toutes(): array
    {
        return Database::pdo()->query('SELECT id_langue, libelle_langue FROM LANGUE ORDER BY libelle_langue')->fetchAll();
    }

    /** @return array<string,?string> id_langue => niveau */
    public static function deUtilisateur(string $idUtilisateur): array
    {
        $st = Database::pdo()->prepare('SELECT id_langue, niveau_langue FROM PARLER WHERE id_utilisateur = :id');
        $st->execute(['id' => $idUtilisateur]);
        $r = [];
        foreach ($st->fetchAll() as $l) {
            $r[(string) $l['id_langue']] = $l['niveau_langue'];
        }
        return $r;
    }

    /** Remplace les langues d'un utilisateur (à appeler dans une transaction). */
    public static function enregistrer(string $idUtilisateur, array $langues): void
    {
        $pdo = Database::pdo();
        $pdo->prepare('DELETE FROM PARLER WHERE id_utilisateur = :id')->execute(['id' => $idUtilisateur]);
        $ins = $pdo->prepare('INSERT INTO PARLER (id_langue, id_utilisateur, niveau_langue) VALUES (:l, :u, :n)');
        foreach ($langues as $idLangue => $niv) {
            $ins->execute(['l' => $idLangue, 'u' => $idUtilisateur, 'n' => $niv]);
        }
    }
}
