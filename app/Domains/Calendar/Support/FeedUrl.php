<?php

namespace App\Domains\Calendar\Support;

/**
 * Checks calendar feed addresses before the server fetches them, so a subscription cannot be
 * used to reach the server's own network: https only (webcal is read as https), no
 * credentials in the URL, and every address the host resolves to must be public.
 */
class FeedUrl
{
    public static function normalize(string $url): string
    {
        $url = trim($url);

        return preg_replace('/^webcals?:\/\//i', 'https://', $url) ?? $url;
    }

    public static function isAllowed(string $url): bool
    {
        return self::pinnedAddress($url) !== null;
    }

    /**
     * The public address to connect to, or null when the URL is not allowed. Fetching through
     * this address (rather than resolving again) stops DNS answers changing in between.
     *
     * @return array{host: string, ip: string}|null
     */
    public static function pinnedAddress(string $url): ?array
    {
        $parts = parse_url($url);

        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https' || ! isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        if (isset($parts['port']) && $parts['port'] !== 443) {
            return null;
        }

        $addresses = self::resolve($parts['host']);

        if ($addresses === []) {
            return null;
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return null;
            }
        }

        return ['host' => trim($parts['host'], '[]'), 'ip' => $addresses[0]];
    }

    /**
     * @return list<string>
     */
    private static function resolve(string $host): array
    {
        $host = trim($host, '[]');

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        $resolver = app()->bound('feed-url.resolver') ? app('feed-url.resolver') : null;

        if (is_callable($resolver)) {
            /** @var list<string> */
            return $resolver($host);
        }

        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];

        return array_values(array_filter(array_map(fn (array $record): ?string => $record['ip'] ?? $record['ipv6'] ?? null, $records)));
    }
}
