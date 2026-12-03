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

        $specific = null;
        if ($vendorProfileId !== null && $vendorProfileId > 0) {
            foreach ($configs as $config) {
                if ((int) ($config['vendor_profile_id'] ?? 0) === $vendorProfileId) {
                    $specific = $config;
                    break;
                }
            }
        }

        if ($specific === null) {
            foreach ($configs as $config) {
                foreach (array_filter(array_map('trim', explode(',', (string) ($config['product_classes'] ?? '')))) as $pattern) {
                    if (self::matches($productClass, $pattern)) {
                        $specific = $config;
                        break 2;
                    }
                }
            }
        }

        // Shared configuration: no vendor profile and no product-class filter.
        // Merge it underneath a specific profile so newly added vendor profiles
        // inherit common security modes and password paths without duplicate edits.
        $shared = null;
        foreach ($configs as $config) {
            $profileId = (int) ($config['vendor_profile_id'] ?? 0);
            $productPatterns = trim((string) ($config['product_classes'] ?? ''));
            if ($profileId === 0 && $productPatterns === '') {
                $shared = $config;
                break;
            }
        }

        if ($shared === null) {
            // Built-in standards-based default: adding a vendor profile or a new
            // ONT model does not require cloning a WiFi Security Config row.
            $shared = [
                'id' => 0,
                'vendor_profile_id' => null,
                'product_classes' => '',
                'password_parameter_path' => implode(',', [
                    'InternetGatewayDevice.LANDevice.*.WLANConfiguration.*.KeyPassphrase',
                    'InternetGatewayDevice.LANDevice.*.WLANConfiguration.*.PreSharedKey.1.KeyPassphrase',
                    'InternetGatewayDevice.LANDevice.*.WLANConfiguration.*.PreSharedKey.1.PreSharedKey',
                    'Device.WiFi.AccessPoint.*.Security.KeyPassphrase',
                ]),
                'security_types_mapping' => 'None,WEP-64,WEP-128,WPA,WPA2,WPA/WPA2,WPAand11i',
            ];
        }

        if ($specific !== null) {
            $merged = $shared;
            foreach ($specific as $key => $value) {
                // Empty per-vendor fields inherit the shared default; non-empty
                // values remain explicit overrides for that vendor.
                if ($value !== null && (!is_string($value) || trim($value) !== '')) {
                    $merged[$key] = $value;
                }
            }
            return $merged;
        }
        return $shared;
    }
}
