<?php
declare(strict_types=1);

/** Conformité RGPD : comptes inactifs, archivage, consentements, demandes des personnes, registre des traitements. */
final class Rgpd
{
    // ------------------------------------------------------------ comptes inactifs

    /**
     * FROM/WHERE des comptes inactifs : PARTICIPANTS uniquement (seuls à s'inscrire aux expérimentations ;
     * chercheurs, ingénieurs, etc. n'ont pas d'inscription), non déjà anonymisés, sans inscription depuis $mois mois.
     */
    private static function whereInactifs(int $mois): string
    {
        $m = max(1, $mois);
        return "FROM UTILISATEUR u
                WHERE LOWER(COALESCE(u.role_utilisateur, '')) = 'participant'
                  AND u.email_utilisateur NOT LIKE '%@" . DOMAINE_ANONYME . "'
                  AND u.date_creation_compte < DATE_SUB(CURDATE(), INTERVAL $m MONTH)
                  AND NOT EXISTS (SELECT 1 FROM INSCRIPTION i
                                  WHERE i.id_utilisateur = u.id_utilisateur
                                    AND i.date_inscription >= DATE_SUB(CURDATE(), INTERVAL $m MONTH))";
    }

    public static function nbInactifs(int $mois): int
    {
        return Database::compter('SELECT COUNT(*) ' . self::whereInactifs($mois));
    }

    public static function listeInactifs(int $mois, int $limite = 100): array
    {
        return Database::pdo()->query('SELECT u.id_utilisateur, u.nom_utilisateur, u.prenom_utilisateur, u.email_utilisateur, u.date_creation_compte '
            . self::whereInactifs($mois) . ' ORDER BY u.date_creation_compte LIMIT ' . (int) $limite)->fetchAll();
    }

    /** Anonymise tous les comptes inactifs (sauf $sauf). Retourne le nombre de comptes anonymisés. */
    public static function anonymiserInactifs(int $mois, ?string $sauf = null): int
    {
        $n = 0;
        foreach (self::listeInactifs($mois, 5000) as $u) {
            if ($u['id_utilisateur'] !== $sauf && Utilisateur::anonymiser((string) $u['id_utilisateur'])) {
                $n++;
            }
        }
        return $n;
    }

    // ------------------------------------------------------------ archivage des expérimentations

    private static function whereAArchiver(int $mois): string
    {
        $m = max(1, $mois);
        return "FROM EXPERIMENTATION
                WHERE date_fin_exp < DATE_SUB(CURDATE(), INTERVAL $m MONTH)
                  AND LOWER(COALESCE(statut_exp, '')) NOT LIKE '%archiv%'";
    }

    public static function nbAArchiver(int $mois): int
    {
        return Database::compter('SELECT COUNT(*) ' . self::whereAArchiver($mois));
    }

    public static function listeAArchiver(int $mois, int $limite = 100): array
    {
        return Database::pdo()->query('SELECT * ' . self::whereAArchiver($mois) . ' ORDER BY date_fin_exp LIMIT ' . (int) $limite)->fetchAll();
    }

    /** Archive les expérimentations terminées depuis plus de $mois mois. Retourne le nombre archivé. */
    public static function archiver(int $mois): int
    {
        $m = max(1, $mois);
        $st = Database::pdo()->prepare("UPDATE EXPERIMENTATION SET statut_exp = :s
            WHERE date_fin_exp < DATE_SUB(CURDATE(), INTERVAL $m MONTH)
              AND LOWER(COALESCE(statut_exp, '')) NOT LIKE '%archiv%'");
        $st->execute(['s' => STATUT_EXP_ARCHIVE]);
        return $st->rowCount();
    }

    // ------------------------------------------------------------ consentements

    /** % d'utilisateurs (hors admins) ayant un consentement valide. */
    public static function pctConsentement(): int
    {
        $st = Database::pdo()->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN ' . SQL_CONSENTEMENT . ' THEN 1 ELSE 0 END), 0) AS ok
            FROM UTILISATEUR WHERE COALESCE(LOWER(role_utilisateur), \'\') <> LOWER(:admin)');
        $st->execute(['admin' => ROLE_ADMIN]);
        $c = $st->fetch();
        return ($c && (int) $c['total'] > 0) ? (int) round((int) $c['ok'] * 100 / (int) $c['total']) : 0;
    }

    // ------------------------------------------------------------ demandes des personnes

    public static function demandesEnAttente(): array
    {
        return Database::pdo()->query("SELECT d.*, u.prenom_utilisateur, u.nom_utilisateur FROM DEMANDE_RGPD d
            LEFT JOIN UTILISATEUR u ON u.id_utilisateur = d.id_utilisateur
            WHERE d.statut_demande = 'en_attente' ORDER BY d.date_demande")->fetchAll();
    }

    /**
     * Traite une demande : « accepter » (une demande de suppression supprime définitivement le compte)
     * ou « refuser ». @return array{type:string,id:string,statut:string}
     */
    public static function traiterDemande(int $idDemande, string $decision, string $acteurId): array
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare("SELECT * FROM DEMANDE_RGPD WHERE id_demande = :i AND statut_demande = 'en_attente'");
        $st->execute(['i' => $idDemande]);
        $dem = $st->fetch();
        if (!$dem) {
            throw new RuntimeException('Demande introuvable ou déjà traitée.');
        }
        if ($decision === 'accepter') {
            if ($dem['type_demande'] === 'suppression') {
                if ($dem['id_utilisateur'] === $acteurId) {
                    throw new RuntimeException('Vous ne pouvez pas traiter votre propre demande de suppression.');
                }
                try {
                    Utilisateur::supprimer((string) $dem['id_utilisateur']);   // droit à l'effacement : suppression définitive
                } catch (RuntimeException $e) {
                    throw new RuntimeException($e->getMessage() . ' Traitez cette demande depuis la page Comptes utilisateurs (suppression avec transfert), puis revenez la clôturer.');
                }
            }
            $statut = 'traitee';
        } elseif ($decision === 'refuser') {
            $statut = 'refusee';
        } else {
            throw new RuntimeException('Décision invalide.');
        }
        $pdo->prepare('UPDATE DEMANDE_RGPD SET statut_demande = :s, date_traitement = NOW() WHERE id_demande = :i')
            ->execute(['s' => $statut, 'i' => $idDemande]);
        return ['type' => (string) $dem['type_demande'], 'id' => (string) $dem['id_utilisateur'], 'statut' => $statut];
    }

    // ------------------------------------------------------------ registre des traitements

    /** Lignes du registre (CSV), avec les durées de conservation paramétrées. */
    public static function registre(): array
    {
        $cons = Parametre::get('rgpd.conservation_mois') . ' mois après la fin de l’expérimentation';
        $inact = Parametre::get('rgpd.inactivite_mois') . ' mois d’inactivité avant anonymisation';
        return [
            ['Traitement', 'Finalité', 'Catégories de données', 'Personnes concernées', 'Durée de conservation', 'Base légale'],
            ['Gestion des comptes', 'Authentification et gestion des droits', 'Identité, courriel, rôle, mot de passe (haché)', 'Tous les utilisateurs', 'Participants : ' . $inact, 'Mission d’intérêt public'],
            ['Gestion des participations', 'Inscription et suivi des participants aux expérimentations', 'Profil (âge, genre, langues…), inscriptions, créneaux', 'Participants', $cons, 'Consentement'],
            ['Consentements', 'Preuve du consentement des participants', 'Date et statut du consentement', 'Participants', $cons, 'Obligation légale'],
            ['Rétributions', 'Attribution et suivi des rétributions', 'Type et statut de rétribution', 'Participants', $cons, 'Consentement'],
            ['Journal d’activité', 'Sécurité et traçabilité', 'Identifiant, adresse IP, actions', 'Tous les utilisateurs', '6 mois à 1 an (recommandation CNIL)', 'Intérêt légitime'],
        ];
    }
}
