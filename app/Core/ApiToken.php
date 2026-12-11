<?php

declare(strict_types=1);

namespace App\Core;

final class ApiToken
{
    private const DEFAULT_TTL = 30 * 24 * 3600; // 30 días para clientes offline

    /**
     * Emite un token firmado HMAC-SHA256 con huella de contraseña para invalidación automática.
     *
     * @param array<string, mixed> $user
     */
    public static function issue(array $user, int $ttlSeconds = self::DEFAULT_TTL): string
    {
        $now     = time();
        $payload = [
            'uid'  => (int) ($user['id'] ?? 0),
            'uuid' => (string) ($user['uuid'] ?? ''),
            'ver'  => self::passwordFingerprint((string) ($user['clave'] ?? '')),
            'iat'  => $now,
            'exp'  => $now + max(60, $ttlSeconds),
        ];

        $encoded = self::base64UrlEncode((string) json_encode($payload, JSON_UNESCAPED_UNICODE));
        $sig     = self::base64UrlEncode(hash_hmac('sha256', $encoded, self::secret(), true));

        return $encoded . '.' . $sig;
    }

    /**
     * Valida firma y expiración. Retorna el payload o null si es inválido.
     *
     * @return array<string, mixed>|null
     */
    public static function verify(string $token): ?array
    {
        $parts = explode('.', trim($token));
        if (count($parts) !== 2) {
            return null;
        }

        [$encoded, $sig] = $parts;
        $expected = self::base64UrlEncode(hash_hmac('sha256', $encoded, self::secret(), true));
        if (!hash_equals($expected, $sig)) {
            return null;
        }

        $decoded = json_decode(self::base64UrlDecode($encoded), true);
        if (!is_array($decoded)) {
            return null;
        }

        $exp = (int) ($decoded['exp'] ?? 0);
        if ($exp <= time() || (int) ($decoded['uid'] ?? 0) <= 0) {
            return null;
        }

        return $decoded;
    }

    public static function passwordFingerprint(string $passwordHash): string
    {
        return substr(hash('sha256', $passwordHash), 0, 12);
    }

    public static function extractBearer(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        if ($header === '' && function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $k => $v) {
                    if (strtolower((string) $k) === 'authorization') {
                        $header = (string) $v;
                        break;
                    }
                }
            }
        }

        if (preg_match('/^Bearer\s+(.+)$/i', trim($header), $m) === 1) {
            return trim($m[1]);
        }

        return null;
    }

    private static function secret(): string
    {
        $configFile = dirname(__DIR__, 2) . '/config/database.php';
        $cfg        = is_file($configFile) ? (require $configFile) : [];
        if (is_array($cfg) && !empty($cfg['API_SECRET'])) {
            return (string) $cfg['API_SECRET'];
        }

        $seed = is_array($cfg)
            ? implode('|', [
                (string) ($cfg['DB_HOST'] ?? ''),
                (string) ($cfg['DB_NAME'] ?? ''),
                (string) ($cfg['DB_USER'] ?? ''),
                (string) ($cfg['DB_PASS'] ?? ''),
            ])
            : 'iglesia-app-default';

        return hash('sha256', $seed . '|iglesia-app-api-v1');
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat('=', 4 - $pad);
        }
        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}
