<?php
declare(strict_types=1);

/** Indicateurs du tableau de bord administrateur. */
final class Statistique
{
    /** @return array{comptes:int,nouveaux:int,exp_en_cours:int,labos:int} */
    public static function generales(): array
    {
        $enCours = 'date_debut_exp <= CURDATE() AND date_fin_exp >= CURDATE()';
        return [
            'comptes'      => Database::compter('SELECT COUNT(*) FROM UTILISATEUR'),
            'nouveaux'     => Database::compter('SELECT COUNT(*) FROM UTILISATEUR WHERE date_creation_compte >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)'),
            'exp_en_cours' => Database::compter("SELECT COUNT(*) FROM EXPERIMENTATION WHERE $enCours"),
            'labos'        => Database::compter("SELECT COUNT(DISTINCT eq.id_labo) FROM EXPERIMENTATION ex
                JOIN EQUIPE eq ON eq.id_equipe = ex.id_equipe WHERE ex.date_debut_exp <= CURDATE() AND ex.date_fin_exp >= CURDATE()"),
        ];
    }

    /** @return array{inactifs:int,a_archiver:int,pct_consent:int} */
    public static function conformite(): array
    {
        return [
            'inactifs'    => Rgpd::nbInactifs(Parametre::int('rgpd.inactivite_mois')),
            'a_archiver'  => Rgpd::nbAArchiver(Parametre::int('rgpd.archivage_mois')),
            'pct_consent' => Rgpd::pctConsentement(),
        ];
    }
}
