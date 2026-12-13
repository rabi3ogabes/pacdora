<?php

namespace App\Services\Import;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Outbound fetcher for admin-supplied URLs with SSRF protection: HTTPS only, public IPs only,
 * DNS pinned to the validated address, redirects re-validated hop by hop, and a hard size cap.
 */
class SafeHttp
{
    public function get(string $url, int $maxBytes, int $timeout = 20): string
    {
        for ($hop = 0; $hop < 4; $hop++) {
            [$host, $ip] = $this->validate($url);

            $response = Http::withOptions([
                'allow_redirects' => false,
                'curl' => [CURLOPT_RESOLVE => ["{$host}:443:{$ip}"], CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_MAXFILESIZE => $maxBytes],
                'progress' => function ($total, $downloaded) use ($maxBytes) {
                    if ($downloaded > $maxBytes) {
                        throw new RuntimeException('The remote file is larger than the allowed size.');
                    }
                },
            ])->withUserAgent('CatalogImporter/1.0')->timeout($timeout)->connectTimeout(8)->get($url);

            if ($response->redirect() && $response->header('Location')) {
                $url = $this->absolute($response->header('Location'), $url);

                continue;
            }
            if (! $response->successful()) {
                throw new RuntimeException("The remote server answered HTTP {$response->status()}.");
            }
            $body = $response->body();
            if (strlen($body) > $maxBytes) {
                throw new RuntimeException('The remote file is larger than the allowed size.');
            }

            return $body;
        }

        throw new RuntimeException('Too many redirects.');
    }

    /** @return array{0:string,1:string} host and the validated IP it resolves to */
    public function validate(string $url): array
    {
        $parts = parse_url($url);
        if (! $parts || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            throw new RuntimeException('Only https:// URLs are allowed.');
        }
        if (isset($parts['user']) || isset($parts['pass']) || (isset($parts['port']) && (int) $parts['port'] !== 443)) {
            throw new RuntimeException('URLs with credentials or custom ports are not allowed.');
        }

        $host = strtolower($parts['host']);
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (! $ips) {
            throw new RuntimeException("Could not resolve {$host}.");
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('The URL points to a private or reserved network address.');
            }
        }

        return [$host, $ips[0]];
    }

    private function absolute(string $location, string $base): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }
        $b = parse_url($base);

        return 'https://'.$b['host'].'/'.ltrim($location, '/');
    }
}
