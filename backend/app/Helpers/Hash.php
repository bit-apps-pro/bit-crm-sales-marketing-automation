<?php

namespace BitApps\Crm\Helpers;

use BitApps\Crm\Config;

class Hash
{
    public const CIPHER = 'aes-256-cbc';

    /**
     * Marks a value encrypted with the v2 key. Values written before v2 carry no
     * prefix (urlencode never emits a bare ':', so an old value can't start with this).
     */
    private const V2_PREFIX = 'v2:';

    public static function encrypt($data)
    {
        $secretKey = self::secretKey();
        $ivLength = openssl_cipher_iv_length(self::CIPHER);
        $iv = openssl_random_pseudo_bytes($ivLength);
        $cipherText = openssl_encrypt($data, self::CIPHER, $secretKey, 0, $iv);

        return self::V2_PREFIX . urlencode($iv . $cipherText);
    }

    public static function decrypt($encryptedData)
    {
        if (strpos((string) $encryptedData, self::V2_PREFIX) === 0) {
            $secretKey = self::secretKey();
            $encryptedData = substr((string) $encryptedData, \strlen(self::V2_PREFIX));
        } else {
            $secretKey = self::legacyKey();
        }

        $decode = urldecode((string) $encryptedData);
        $ivLength = openssl_cipher_iv_length(self::CIPHER);
        $iv = substr($decode, 0, $ivLength);
        $cipherText = substr($decode, $ivLength);

        return openssl_decrypt($cipherText, self::CIPHER, $secretKey, 0, $iv);
    }

    /**
     * The v2 key: an unguessable UUID, created once and stored. The legacy key was
     * VAR_PREFIX . time(), whose only unknown is a timestamp, a range an attacker
     * can scan in seconds, so a leaked ciphertext could be cracked offline. A UUID
     * has no such structure, so the same scan is infeasible.
     */
    private static function secretKey(): string
    {
        $secretKey = Config::getOption('secret_key_v2');
        if (!$secretKey) {
            $secretKey = wp_generate_uuid4();
            Config::addOption('secret_key_v2', $secretKey, true);
        }

        return $secretKey;
    }

    /**
     * The original key, kept so values written before v2 (saved IMAP and calendar
     * passwords) stay readable. Each upgrades to v2 the next time it is saved.
     */
    private static function legacyKey(): string
    {
        return (string) Config::getOption('secret_key');
    }
}
