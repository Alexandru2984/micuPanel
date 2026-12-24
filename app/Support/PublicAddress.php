<?php

namespace App\Support;

/**
 * Resolves the host of a URL to one public address, so monitoring requests can
 * be pinned to it. Without this, a project URL could be pointed at loopback,
 * the private network or a cloud metadata service (SSRF), including through a
 * DNS answer that changes between the check and the request.
 */
class PublicAddress
{
    public function resolve(string $host): ?string
    {
        $host = trim($host, '[]');

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return self::isPublic($host) ? $host : null;
        }

        foreach ($this->lookup($host) as $ip) {
            if (self::isPublic($ip)) {
                return $ip;
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    protected function lookup(string $host): array
    {
        $ipv4 = gethostbynamel($host) ?: [];

        return $ipv4 ?: array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6');
    }

    public static function isPublic(string $ip): bool
    {
        if (config('micupanel.monitor.allow_private')) {
            return filter_var($ip, FILTER_VALIDATE_IP) !== false;
        }

        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return true;
        }

        // Only global unicast, minus 6to4, which can wrap a private IPv4.
        $prefix = unpack('n', (string) inet_pton($ip))[1];

        return $prefix >= 0x2000 && $prefix <= 0x3FFF && $prefix !== 0x2002;
    }
}
