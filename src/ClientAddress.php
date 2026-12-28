<?php

declare(strict_types=1);

namespace Modules\Addons\VPNDetection;

/**
 * The visitor's address, read from the connection and believed from a forwarding header only when
 * the connection is a proxy the operator listed: `CF-Connecting-IP` from Cloudflare's edge alone, since
 * any other proxy passes the header on as the visitor sent it, and `X-Forwarded-For` from the rest.
 *
 * pnlcs trusts every proxy for `X-Forwarded-For`, so the panel's own `request()->ip()` is whatever a
 * visitor sends. This reads `REMOTE_ADDR` instead.
 */
final class ClientAddress
{
    /**
     * @param array<string, mixed> $server the request's `$_SERVER`
     * @param list<string> $trusted the proxies' addresses and CIDR ranges
     */
    public static function from(array $server, array $trusted): ?string
    {
        $peer = self::valid((string) ($server['REMOTE_ADDR'] ?? ''));
        if ($peer === null || !self::listed($peer, $trusted)) {
            return $peer;
        }
        $connecting = self::valid(trim((string) ($server['HTTP_CF_CONNECTING_IP'] ?? '')));
        if ($connecting !== null && self::listed($peer, Ranges::CLOUDFLARE)) {
            return $connecting;
        }
        // The nearest address a listed proxy did not add is the visitor's.
        $hops = array_reverse(array_map('trim', explode(',', (string) ($server['HTTP_X_FORWARDED_FOR'] ?? ''))));
        foreach ($hops as $hop) {
            $hop = self::valid(self::withoutPort($hop));
            if ($hop === null) {
                return $peer;
            }
            if (!self::listed($hop, $trusted)) {
                return $hop;
            }
        }
        return $peer;
    }

    /**
     * The operator's setting, one address or CIDR range a line or comma, invalid entries dropped.
     *
     * @return list<string>
     */
    public static function parse(string $setting): array
    {
        $entries = preg_split('/[\s,]+/', $setting, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return array_values(array_filter($entries, static fn (string $e): bool => self::range($e) !== null));
    }

    /**
     * The address in one entry of `X-Forwarded-For`, which some proxies, Azure's Application Gateway among them, write
     * with a port, and an IPv6 one in brackets.
     */
    private static function withoutPort(string $entry): string
    {
        $written = '/^(?:\[([^\]]+)\](?::\d+)?|(\d+(?:\.\d+){3}):\d+)$/';
        return preg_match($written, $entry, $match) === 1 ? ($match[2] ?? $match[1]) : $entry;
    }

    /** A server listening on IPv4 and IPv6 at once writes an IPv4 address as `::ffff:203.0.113.7`: read as the IPv4 one. */
    private static function valid(string $address): ?string
    {
        if (filter_var($address, FILTER_VALIDATE_IP) === false) {
            return null;
        }
        $packed = inet_pton($address);
        return self::isMapped($packed) ? inet_ntop(substr($packed, 12)) : $address;
    }

    private static function isMapped(string $packed): bool
    {
        return strlen($packed) === 16 && str_starts_with($packed, str_repeat("\0", 10) . "\xff\xff");
    }

    /** @param list<string> $trusted */
    private static function listed(string $address, array $trusted): bool
    {
        $packed = inet_pton($address);
        foreach ($trusted as $entry) {
            $range = self::range($entry);
            if ($range === null || strlen($range[0]) !== strlen($packed)) {
                continue;
            }
            [$network, $bits] = $range;
            $bytes = intdiv($bits, 8);
            if (substr($packed, 0, $bytes) !== substr($network, 0, $bytes)) {
                continue;
            }
            $rest = $bits % 8;
            if ($rest === 0) {
                return true;
            }
            $mask = (0xff << (8 - $rest)) & 0xff;
            if ((ord($packed[$bytes]) & $mask) === (ord($network[$bytes]) & $mask)) {
                return true;
            }
        }
        return false;
    }

    /** @return array{0: string, 1: int}|null the packed network and its prefix length */
    private static function range(string $entry): ?array
    {
        [$address, $bits] = array_pad(explode('/', $entry, 2), 2, null);
        $packed = self::valid((string) $address) === null ? false : inet_pton((string) $address);
        if ($packed === false) {
            return null;
        }
        $max = strlen($packed) * 8;
        $bits ??= (string) $max;
        if (!ctype_digit($bits) || (int) $bits > $max) {
            return null;
        }
        if (self::isMapped($packed) && (int) $bits >= 96) {
            return [substr($packed, 12), (int) $bits - 96];
        }
        return [$packed, (int) $bits];
    }
}
