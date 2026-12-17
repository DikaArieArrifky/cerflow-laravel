<?php

namespace App\Services;

use InvalidArgumentException;

final class AIEndpoint
{
    public const OPENAI = 'https://api.openai.com/v1';
    public const ANTHROPIC = 'https://api.anthropic.com/v1';

    // Pin the validated public address so a second DNS lookup cannot redirect
    // a request to an internal service. Private endpoints require explicit trust.
    public static function options(string $url): array
    {
        if (in_array($url, [self::OPENAI, self::ANTHROPIC, ...config('services.router_urls')], true)) {
            return [];
        }

        if (! preg_match('~^https://([a-zA-Z0-9.-]+)(?::([0-9]{1,5}))?(?:/[a-zA-Z0-9._%/@+-]+)?$~D', $url, $parts)
            || ! filter_var($parts[1], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || ! preg_match('/\.[a-zA-Z]{2,}$/D', $parts[1])
            || ! extension_loaded('curl')) {
            throw new InvalidArgumentException('Gunakan domain HTTPS publik atau daftarkan Base URL di AI_ROUTER_URLS.');
        }

        $host = strtolower($parts[1]);
        $port = (int) (($parts[2] ?? '') ?: 443);
        $addresses = gethostbynamel($host) ?: [];
        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) {
                return ['proxy' => '', 'curl' => [
                    CURLOPT_RESOLVE => ["{$host}:{$port}:{$address}"],
                    CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                    CURLOPT_FRESH_CONNECT => true,
                ]];
            }
        }

        throw new InvalidArgumentException('Domain tidak memiliki IPv4 publik. Periksa alamat atau daftarkan server privat di AI_ROUTER_URLS.');
    }
}
