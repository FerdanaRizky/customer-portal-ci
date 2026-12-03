<?php

namespace App\Libraries;

final class AcsWifiSecurityConfigResolver
{
    private static function matches(string $value, string $pattern): bool
    {
        $value = trim($value);
        $pattern = trim($pattern);
        if ($value === '' || $pattern === '') return false;
        if (str_contains($pattern, '*')) {
            $regex = '/^' . str_replace('\\*', '.*', preg_quote($pattern, '/')) . '$/i';
            return (bool) preg_match($regex, $value);
        }
        return strcasecmp($value, $pattern) === 0;
    }

    public static function resolve(array $configs, ?int $vendorProfileId, string $productClass): ?array
    {
        usort($configs, static fn(array $a, array $b): int => (int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0));

        if ($vendorProfileId !== null && $vendorProfileId > 0) {
            foreach ($configs as $config) {
                if ((int) ($config['vendor_profile_id'] ?? 0) === $vendorProfileId) {
                    return $config;
                }
            }
        }

        foreach ($configs as $config) {
            foreach (array_filter(array_map('trim', explode(',', (string) ($config['product_classes'] ?? '')))) as $pattern) {
                if (self::matches($productClass, $pattern)) return $config;
            }
        }

        // Shared configuration: no vendor profile and no product-class filter.
        // This becomes the reusable default for newly added vendors/models.
        foreach ($configs as $config) {
            $profileId = (int) ($config['vendor_profile_id'] ?? 0);
            $productPatterns = trim((string) ($config['product_classes'] ?? ''));
            if ($profileId === 0 && $productPatterns === '') return $config;
        }

        return null;
    }
}
