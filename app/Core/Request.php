<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    /**
     * Devuelve la IP real del cliente, priorizando CF-Connecting-IP cuando la app
     * opera detrás del proxy de Cloudflare y validando siempre el formato IP.
     */
    public static function clientIp(string $fallback = 'unknown'): string
    {
        $cfIp = trim((string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
        if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP) !== false) {
            return $cfIp;
        }

        $remoteAddr = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($remoteAddr !== '' && filter_var($remoteAddr, FILTER_VALIDATE_IP) !== false) {
            return $remoteAddr;
        }

        return $fallback;
    }
}
