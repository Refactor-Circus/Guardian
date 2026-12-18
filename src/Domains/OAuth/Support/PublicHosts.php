<?php

declare(strict_types=1);

namespace RefactorCircus\Guardian\Domains\OAuth\Support;

/**
 * Whether a host resolves only to public addresses: the SSRF guard for
 * fetching Client ID Metadata Documents (draft §6.4). A host that does not
 * resolve, or resolves to any private, loopback, link-local or reserved
 * address, is refused. Bound as a singleton so tests can swap the lookup.
 */
class PublicHosts
{
    public function isPublic(string $host): bool
    {
        return $this->addresses($host) !== null;
    }

    /**
     * The host's addresses when every one is public, for the caller to pin
     * the connection to (so a second DNS answer cannot point elsewhere);
     * null when any is private, reserved or there are none.
     *
     * @return non-empty-list<string>|null
     */
    public function addresses(string $host): ?array
    {
        $host = trim($host, '[]');

        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : $this->resolve($host);

        if ($addresses === []) {
            return null;
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return null;
            }
        }

        return $addresses;
    }

    /**
     * @return list<string>
     */
    protected function resolve(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        $addresses = [];

        foreach (is_array($records) ? $records : [] as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;

            if (is_string($address)) {
                $addresses[] = $address;
            }
        }

        return $addresses;
    }
}
