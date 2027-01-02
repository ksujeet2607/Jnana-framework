<?php

declare(strict_types=1);

namespace Jnana\Http;

/**
 * Finds the address of the visitor.
 *
 * Anyone can send an X-Forwarded-For header, so it is read only when the request
 * comes from a proxy listed in TRUSTED_PROXIES (addresses or ranges, separated by commas).
 */
final class ClientIp
{
    public static function resolve(array $server): string
    {
        $remote = (string) ($server['REMOTE_ADDR'] ?? '');
        $proxies = array_filter(array_map('trim', explode(',', (string) (getenv('TRUSTED_PROXIES') ?: ''))));

        if ($remote === '' || !self::inAny($remote, $proxies)) {
            return $remote !== '' ? $remote : '0.0.0.0';
        }

        // Every proxy adds the address it saw at the end, so the first unknown one from the right is the visitor.
        foreach (array_reverse(explode(',', (string) ($server['HTTP_X_FORWARDED_FOR'] ?? ''))) as $address) {
            $address = trim($address);
            if (filter_var($address, FILTER_VALIDATE_IP) === false) {
                break;
            }
            if (!self::inAny($address, $proxies)) {
                return $address;
            }
        }

        return $remote;
    }

    /** IPv4 or IPv6 address against an address or a range such as 10.0.0.0/8. */
    public static function matches(string $ip, string $range): bool
    {
        [$network, $bits] = array_pad(explode('/', trim($range), 2), 2, null);
        $address = @inet_pton($ip);
        $network = @inet_pton($network);

        if ($address === false || $network === false || strlen($address) !== strlen($network)) {
            return false;
        }

        $length = strlen($address) * 8;
        if ($bits === null) {
            return $address === $network;
        }
        if (!ctype_digit($bits) || (int) $bits > $length) {
            return false;
        }

        $bytes = intdiv((int) $bits, 8);
        $rest = (int) $bits % 8;
        if (substr($address, 0, $bytes) !== substr($network, 0, $bytes)) {
            return false;
        }

        return $rest === 0 || (ord($address[$bytes]) >> (8 - $rest)) === (ord($network[$bytes]) >> (8 - $rest));
    }

    private static function inAny(string $ip, array $ranges): bool
    {
        foreach ($ranges as $range) {
            if (self::matches($ip, $range)) {
                return true;
            }
        }

        return false;
    }
}
