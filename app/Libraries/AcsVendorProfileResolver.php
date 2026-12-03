<?php

namespace App\Libraries;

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
            $regex = '/^' . str_replace('\\*', '.*', preg_quote($pattern, '/')) . '$/i';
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

        $candidates = [];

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

            // Profiles without identity criteria are never a catch-all.
            if (!$manufacturerPatterns && !$productPatterns && $profileOui === '') {
                continue;
            }

            $manufacturerMatched = $manufacturerPatterns
                ? self::matchesAny($manufacturer, $manufacturerPatterns)
                : false;
            $productMatched = $productPatterns
                ? self::matchesAny($productText, $productPatterns)
                : false;
            $ouiMatched = $profileOui !== '' && $oui !== '' && $profileOui === $oui;

            // OUI is an explicit hardware identifier and remains a strict constraint.
            if ($profileOui !== '' && !$ouiMatched) {
                continue;
            }

            // When product patterns exist, use them as the primary model match.
            // Manufacturer strings reported by ACS often differ between firmware
            // revisions (for example chipset/vendor aliases vs. "ZTE").
            // Do not reject a valid product-class match only because that string
            // differs. If no product patterns exist, manufacturer is the fallback.
            if ($productPatterns && !$productMatched) {
                continue;
            }
            if (!$productPatterns && $manufacturerPatterns && !$manufacturerMatched) {
                continue;
            }
            if (!$productPatterns && !$manufacturerPatterns && !$ouiMatched) {
                continue;
            }

            $score = 0;
            if ($ouiMatched) $score += 100;
            if ($productMatched) $score += 20;
            if ($manufacturerMatched) $score += 5;

            $candidates[] = [
                'profile' => $profile,
                'score' => $score,
                'priority' => (int) ($profile['match_priority'] ?? 0),
                'id' => (int) ($profile['id'] ?? 0),
            ];
        }

        if (!$candidates) {
            // Built-in generic profile: unknown/new vendors can still use the
            // standard TR-098/TR-181 mappings. It is deliberately not persisted
            // to the database and has no vendor-specific overrides.
            if ($manufacturer !== '' || $productClass !== '' || $model !== '' || $oui !== '') {
                return [
                    'id' => 0,
                    'vendor_name' => 'Generic (TR-098 / TR-181)',
                    'manufacturer' => $manufacturer,
                    'manufacturer_patterns' => '',
                    'product_class' => $productClass,
                    'product_patterns' => '',
                    'model' => $model,
                    'oui' => '',
                    'parameter_prefix' => 'InternetGatewayDevice',
                    'match_priority' => -1,
                    'is_active' => 1,
                    '_is_generic_fallback' => true,
                ];
            }
            return null;
        }

        usort($candidates, static function (array $a, array $b): int {
            $score = $b['score'] <=> $a['score'];
            if ($score !== 0) return $score;
            $priority = $b['priority'] <=> $a['priority'];
            return $priority !== 0 ? $priority : ($a['id'] <=> $b['id']);
        });

        return $candidates[0]['profile'];

    }
}
