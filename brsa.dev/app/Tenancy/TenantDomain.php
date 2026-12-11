<?php

namespace App\Tenancy;

/**
 * Normalisation et validation des noms d'hôtes des tenants.
 *
 * L'hôte est la seule donnée de routage : il est normalisé avant toute
 * recherche (minuscules, sans port, sans schéma, sans point final) afin que
 * la résolution par domaine soit déterministe et non contournable par une
 * variante de casse.
 */
final class TenantDomain
{
    private function __construct()
    {
    }

    public static function normalize(string $domain): string
    {
        $domain = strtolower(trim($domain));

        if (str_contains($domain, '://')) {
            $domain = strtolower((string) parse_url($domain, PHP_URL_HOST));
        }

        $domain = rtrim($domain, '.');

        // Strip an eventual port, except for bare IPv6 literals.
        if (!str_starts_with($domain, '[') && substr_count($domain, ':') === 1) {
            $domain = explode(':', $domain, 2)[0];
        }

        return $domain;
    }

    public static function isValid(string $domain): bool
    {
        $domain = self::normalize($domain);

        if ($domain === '' || strlen($domain) > 253) {
            return false;
        }

        if (filter_var($domain, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        if ($domain === 'localhost') {
            return true;
        }

        return preg_match(
            '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
            $domain
        ) === 1;
    }
}
