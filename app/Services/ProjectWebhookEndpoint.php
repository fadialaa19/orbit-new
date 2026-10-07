<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class ProjectWebhookEndpoint
{
    public static function resolve(string $url): array
    {
        $parts = parse_url($url);
        $host = $parts['host'] ?? '';
        if (($parts['scheme'] ?? null) !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment']) || ($parts['port'] ?? 443) !== 443 || ! $host) {
            self::reject();
        }
        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (! $addresses) {
            self::reject();
        }
        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                self::reject();
            }
        }

        return [$host, $addresses[0]];
    }

    private static function reject(): never
    {
        throw ValidationException::withMessages(['url' => __('The integration endpoint must use HTTPS on port 443 and resolve only to public addresses.')]);
    }
}
