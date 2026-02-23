<?php

/**
 * Global helper functions.
 *
 * Autoloaded via composer.json files[] directive.
 */

declare(strict_types=1);

if (!function_exists('env')) {
    /**
     * Get an environment variable value.
     *
     * @param string $key The environment variable name
     * @param mixed $default Default value if not set
     * @return mixed
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? getenv($key);

        if ($value === false) {
            return $default;
        }

        return match (strtolower((string) $value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $value,
        };
    }
}

if (!function_exists('generate_uuid')) {
    /**
     * Generate a UUID v4 string.
     *
     * @return string
     */
    function generate_uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}

if (!function_exists('base62_encode')) {
    /**
     * Encode bytes to Base62 string.
     *
     * @param string $data Raw bytes
     * @return string Base62 encoded string
     */
    function base62_encode(string $data): string
    {
        $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        $base = strlen($chars);
        $result = '';

        $number = gmp_import($data);

        while (gmp_cmp($number, 0) > 0) {
            [$number, $remainder] = gmp_div_qr($number, $base);
            $result = $chars[gmp_intval($remainder)] . $result;
        }

        return $result ?: '0';
    }
}

if (!function_exists('hash_ip')) {
    /**
     * Hash an IP address with SHA-256 for privacy.
     *
     * @param string $ip The raw IP address
     * @return string SHA-256 hash of the IP
     */
    function hash_ip(string $ip): string
    {
        return hash('sha256', $ip);
    }
}

if (!function_exists('hash_email')) {
    /**
     * Hash an email address with SHA-256 for privacy in logs.
     *
     * @param string $email The raw email address
     * @return string SHA-256 hash of the email
     */
    function hash_email(string $email): string
    {
        return hash('sha256', strtolower(trim($email)));
    }
}
