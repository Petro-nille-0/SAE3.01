<?php
declare(strict_types=1);

/** Chiffrement des secrets stockés en base (mots de passe / jetons des interfaces externes) : AES-256-GCM. */
final class Crypto
{
    private static function cle(): string
    {
        return hash('sha256', getenv('SAE_APP_KEY') ?: CLE_APPLICATION_DEFAUT, true);
    }

    public static function chiffrer(string $clair): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $c = openssl_encrypt($clair, 'aes-256-gcm', self::cle(), OPENSSL_RAW_DATA, $iv, $tag);
        return base64_encode($iv . $tag . $c);
    }

    public static function dechiffrer(?string $s): string
    {
        $raw = base64_decode((string) $s, true);
        if ($raw === false || strlen($raw) < 29) {
            return '';
        }
        $clair = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::cle(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $clair === false ? '' : $clair;
    }
}
