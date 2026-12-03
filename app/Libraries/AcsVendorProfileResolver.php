<?php

namespace App\\Libraries;

/**
 * Resolve one active ACS vendor profile consistently on device detail and write APIs.
 */
final class AcsVendorProfileResolver
{
    private static function patternMatches(string $value, string $pattern): bool
    {
        $value = trim($value);
        $pattern = trim($pattern);
        if ($value === '' || $pattern === '') {
            return false;
        }

        if (str_contains($pattern, '*')) {
            $regex = '/^' . str_replace('\\\\*', '.*', preg_quote($pattern, '/')) . '$/i';
            return (bool) preg_match($regex, $value);
        }

        return stripos($value, $pattern) !== false;
    }

    private static function matchesAny(string $value, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (self::patternMatches($value, (string) $pattern)) {
                return true;
            }
        }
        return false;
    }

    public static function resolve(
        array $profiles,
        string $manufacturer,
        string $productClass,
        string $model,
        string $oui
    ): ?array {
        $manufacturer = trim($manufacturer);
        $productText = trim($productClass . ' ' . $model);
        $oui = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', $oui));

        usort($profiles, static function (array $a, array $b): int {
            $priority = (int) ($b['match_priority'] ?? 0) <=> (int) ($a['match_priority'] ?? 0);
            return $priority !== 0 ? $priority : ((int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0));
        });

        foreach ($profiles as $profile) {
            if (!(int) ($profile['is_active'] ?? 0)) {
                continue;
            }

            $manufacturerPatterns = array_values(array_filter(array_map(
                'trim',
                explode(',', (string) (($profile['manufacturer_patterns'] ?? '') ?: ($profile['manufacturer'] ?? '')))
            )));
            $productPatterns = array_values(array_filter(array_map(
                'trim',
                explode(',', (string) (($profile['product_patterns'] ?? '') ?: trim(
                    (string) ($profile['product_class'] ?? '') . ',' . (string) ($profile['model'] ?? '')
                )))
            )));
            $profileOui = strtoupper(preg_replace('/[^A-Fa-f0-9]/', '', (string) ($profile['oui'] ?? '')));

            // Profiles without any identity criteria are never a catch-all.
            if (!$manufacturerPatterns && !$productPatterns && $profileOui === '') {
                continue;
            }

            if ($manufacturerPatterns && !self::matchesAny($manufacturer, $manufacturerPatterns)) {
                continue;
            }
            if ($productPatterns && !self::matchesAny($productText, $productPatterns)) {
                continue;
            }
            if ($profileOui !== '' && ($oui === '' || $profileOui !== $oui)) {
                continue;
            }

            return $profile;
        }

        return null;
    }
}
