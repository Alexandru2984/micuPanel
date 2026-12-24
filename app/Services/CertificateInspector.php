<?php

namespace App\Services;

use Illuminate\Support\Carbon;

class CertificateInspector
{
    /**
     * Expiry date of the certificate served at $ip for $host. Verification is
     * off on purpose: an expired certificate is exactly what must be readable,
     * and nothing is sent over this connection.
     */
    public function expiry(string $host, string $ip, int $port = 443): ?Carbon
    {
        $context = stream_context_create(['ssl' => [
            'capture_peer_cert' => true,
            'peer_name' => $host,
            'verify_peer' => false,
            'verify_peer_name' => false,
        ]]);

        $address = str_contains($ip, ':') ? "[{$ip}]" : $ip;
        $socket = @stream_socket_client("ssl://{$address}:{$port}", $code, $message, 5, STREAM_CLIENT_CONNECT, $context);

        if ($socket === false) {
            return null;
        }

        $certificate = stream_context_get_params($socket)['options']['ssl']['peer_certificate'] ?? null;
        fclose($socket);

        $validTo = $certificate ? (openssl_x509_parse($certificate)['validTo_time_t'] ?? null) : null;

        return $validTo ? Carbon::createFromTimestamp($validTo) : null;
    }
}
