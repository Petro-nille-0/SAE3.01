<?php
declare(strict_types=1);

/** Interfaces externes (table SERVICE_EXTERNE) : LimeSurvey, SSO, SMTP, restitutions. */
final class ServiceExterne
{
    /** Champs de configuration de chaque service. type : text | url | number | select | check | secret */
    public const CHAMPS = [
        'limesurvey' => [
            ['url', 'URL du serveur', 'url'], ['identifiant', 'Identifiant', 'text'], ['secret', 'Mot de passe ou jeton', 'secret'],
            ['api', 'Version de l’API', 'select', ['rc2' => 'RemoteControl 2', 'rc1' => 'RemoteControl 1']],
            ['synchro', 'Synchronisation', 'select', ['1h' => 'Toutes les heures', '1j' => 'Tous les jours', 'manuelle' => 'Manuelle']],
            ['auto_assoc', 'Associer automatiquement les questionnaires aux expérimentations', 'check'],
        ],
        'sso' => [
            ['url', 'URL du fournisseur d’identité', 'url'], ['client_id', 'Identifiant client', 'text'], ['secret', 'Secret client', 'secret'],
        ],
        'smtp' => [
            ['hote', 'Serveur SMTP', 'text'], ['port', 'Port', 'number'],
            ['chiffrement', 'Chiffrement', 'select', ['tls' => 'STARTTLS', 'ssl' => 'SSL/TLS', 'aucun' => 'Aucun']],
            ['identifiant', 'Identifiant', 'text'], ['secret', 'Mot de passe', 'secret'], ['expediteur', 'Adresse d’expédition', 'text'],
        ],
        'restitutions' => [
            ['mode', 'Mode d’envoi', 'select', ['courriel' => 'Courriel', 'courrier' => 'Courrier postal']],
            ['expediteur', 'Adresse d’expédition', 'text'],
        ],
    ];
    /** Champs obligatoires pour considérer le service comme « configuré ». */
    private const REQUIS = [
        'limesurvey' => ['url', 'identifiant'], 'sso' => ['url', 'client_id'], 'smtp' => ['hote', 'port'], 'restitutions' => ['expediteur'],
    ];

    public static function codeValide(string $code): bool
    {
        return isset(self::CHAMPS[$code]);
    }

    private static function completer(array $s): array
    {
        $s['cfg'] = json_decode((string) $s['config'], true) ?: [];
        [$s['pastille'], $s['statut']] = self::statut($s);
        return $s;
    }

    public static function trouver(string $code): ?array
    {
        $st = Database::pdo()->prepare('SELECT * FROM SERVICE_EXTERNE WHERE code_service = :c');
        $st->execute(['c' => $code]);
        $s = $st->fetch();
        return $s === false ? null : self::completer($s);
    }

    /** @return array<string,array> code => service (avec 'cfg', 'pastille', 'statut') */
    public static function tous(): array
    {
        $r = [];
        foreach (Database::pdo()->query('SELECT * FROM SERVICE_EXTERNE ORDER BY nom_service')->fetchAll() as $s) {
            $r[$s['code_service']] = self::completer($s);
        }
        return $r;
    }

    private static function configure(array $s): bool
    {
        foreach (self::REQUIS[$s['code_service']] ?? [] as $k) {
            if (trim((string) ($s['cfg'][$k] ?? '')) === '') {
                return false;
            }
        }
        return true;
    }

    /** @return array{0:string,1:string} [classe de la pastille, texte d'état] */
    public static function statut(array $s): array
    {
        if (!self::configure($s)) {
            return ['off', 'Non configuré'];
        }
        if ($s['test_ok'] === null) {
            return ['a-traiter', 'Configuré (non testé)'];
        }
        return (int) $s['test_ok'] === 1 ? ['', 'Connecté'] : ['echec', 'Injoignable'];
    }

    /** Enregistre la configuration saisie. Un secret laissé vide est conservé. */
    public static function enregistrer(string $code, array $post): void
    {
        $s = self::trouver($code);
        if ($s === null) {
            throw new RuntimeException('Service introuvable (table SERVICE_EXTERNE initialisée ? voir sql/admin.sql).');
        }
        $cfg = [];
        $secret = null;
        foreach (self::CHAMPS[$code] as $def) {
            [$nom, $lib, $type] = $def;
            $v = $post[$nom] ?? '';
            if ($type === 'check') {
                $cfg[$nom] = isset($post[$nom]) ? '1' : '0';
            } elseif ($type === 'secret') {
                $secret = trim((string) $v);   // vide = on garde le secret actuel
            } else {
                $v = trim((string) $v);
                if (mb_strlen($v) > 255) {
                    throw new RuntimeException("$lib : 255 caractères maximum.");
                }
                if ($type === 'url' && $v !== '' && !preg_match('#^https?://[^\s]+$#i', $v)) {
                    throw new RuntimeException("$lib : URL http(s) invalide.");
                }
                if ($type === 'number' && $v !== '' && (!ctype_digit($v) || (int) $v < 1 || (int) $v > 65535)) {
                    throw new RuntimeException("$lib : nombre entre 1 et 65535.");
                }
                if ($type === 'select' && !isset($def[3][$v])) {
                    throw new RuntimeException("$lib : valeur invalide.");
                }
                $cfg[$nom] = $v;
            }
        }
        $pdo = Database::pdo();
        $pdo->prepare('UPDATE SERVICE_EXTERNE SET config = :c, test_ok = NULL, dernier_test = NULL WHERE code_service = :s')
            ->execute(['c' => json_encode($cfg, JSON_UNESCAPED_UNICODE), 's' => $code]);
        if ($secret !== null && $secret !== '') {
            $pdo->prepare('UPDATE SERVICE_EXTERNE SET secret_chiffre = :x WHERE code_service = :s')->execute(['x' => Crypto::chiffrer($secret), 's' => $code]);
        }
    }

    /** Teste la configuration ENREGISTRÉE et mémorise le résultat. @return array{0:bool,1:string} [réussi, message] */
    public static function tester(string $code): array
    {
        $s = self::trouver($code);
        if ($s === null) {
            throw new RuntimeException('Service introuvable (table SERVICE_EXTERNE initialisée ? voir sql/admin.sql).');
        }
        [$ok, $msg] = self::testerReseau($s);
        Database::pdo()->prepare('UPDATE SERVICE_EXTERNE SET test_ok = :o, dernier_test = NOW() WHERE code_service = :s')->execute(['o' => $ok ? 1 : 0, 's' => $code]);
        return [$ok, $msg];
    }

    /** Test réseau : authentification API pour LimeSurvey, joignabilité HTTP(S) pour les URL, socket pour SMTP. */
    private static function testerReseau(array $s): array
    {
        $c = $s['cfg'];
        if ($s['code_service'] === 'smtp') {
            $hote = (string) ($c['hote'] ?? ''); $port = (int) ($c['port'] ?? 0);
            if ($hote === '' || $port < 1) {
                return [false, 'Serveur ou port manquant.'];
            }
            $pref = ($c['chiffrement'] ?? '') === 'ssl' ? 'ssl://' : '';
            $f = @stream_socket_client($pref . $hote . ':' . $port, $no, $err, 5);
            if ($f === false) {
                return [false, "Connexion impossible ($err)."];
            }
            fclose($f);
            return [true, 'Serveur SMTP joignable.'];
        }
        $url = (string) ($c['url'] ?? '');
        if (!preg_match('#^https?://#i', $url)) {
            return [false, 'URL manquante ou invalide (http/https).'];
        }
        if ($s['code_service'] === 'limesurvey') {
            // Authentification réelle via l'API RemoteControl (JSON-RPC) : get_session_key puis release_session_key
            $endpoint = stripos($url, 'remotecontrol') !== false ? $url : rtrim($url, '/') . '/index.php/admin/remotecontrol';
            $appel = static function (string $methode, array $params) use ($endpoint) {
                $ctx = stream_context_create(['http' => [
                    'method' => 'POST', 'timeout' => 8, 'ignore_errors' => true, 'follow_location' => 0,
                    'header' => "Content-Type: application/json\r\n",
                    'content' => json_encode(['method' => $methode, 'params' => $params, 'id' => 1]),
                ]]);
                $r = @file_get_contents($endpoint, false, $ctx);
                return $r === false ? null : json_decode($r, true);
            };
            $rep = $appel('get_session_key', [(string) ($c['identifiant'] ?? ''), Crypto::dechiffrer($s['secret_chiffre'] ?? '')]);
            if ($rep === null) {
                return [false, 'Serveur LimeSurvey injoignable ou réponse invalide.'];
            }
            $res = $rep['result'] ?? null;
            if (is_string($res) && $res !== '') {
                $appel('release_session_key', [$res]);
                return [true, 'Authentification LimeSurvey réussie.'];
            }
            return [false, is_array($res) && isset($res['status']) ? 'Refusé : ' . $res['status'] : 'Authentification refusée.'];
        }
        $ctx = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 5, 'ignore_errors' => true, 'follow_location' => 0], 'ssl' => ['verify_peer' => true]]);
        $r = @file_get_contents($url, false, $ctx);
        if ($r === false || empty($http_response_header[0])) {
            return [false, 'Serveur injoignable.'];
        }
        return [true, 'Serveur joignable (' . $http_response_header[0] . ').'];
    }
}
