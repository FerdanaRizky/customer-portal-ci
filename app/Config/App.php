<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class App extends BaseConfig
{
    /**
     * Resolve the application URL from .env first, then the current request.
     * This prevents fresh installations from redirecting to localhost:8080.
     */
    public string $baseURL = '';

    public function __construct()
    {
        parent::__construct();

        $configuredBaseURL = trim((string) env('app.baseURL', ''));
        if ($configuredBaseURL !== '') {
            $this->baseURL = rtrim($configuredBaseURL, '/') . '/';
            return;
        }

        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if (
            ! preg_match('/\A[A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?(?::([0-9]{1,5}))?\z/D', $host, $matches)
            || (isset($matches[1]) && (int) $matches[1] > 65535)
        ) {
            $host = 'localhost';
        }

        $https = (
            ! empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off'
        ) || strtolower((string) ($_SERVER['REQUEST_SCHEME'] ?? '')) === 'https';

        $this->baseURL = ($https ? 'https://' : 'http://') . $host . '/';
    }

    public array $allowedHostnames = [];
    public string $indexPage = '';
    public string $uriProtocol = 'REQUEST_URI';

    /**
     * Allowed characters in request URIs.
     */
    public string $permittedURIChars = 'a-z 0-9~%.:_\\-';

    public string $defaultLocale = 'id';
    public bool $negotiateLocale = false;
    public array $supportedLocales = ['id', 'en'];
    public string $appTimezone = 'Asia/Jakarta';
    public string $charset = 'UTF-8';
    public bool $forceGlobalSecureRequests = false;

    /** Session and cookie hardening for the HTTPS customer portal. */
    public bool $cookieSecure = true;
    public bool $cookieHTTPOnly = true;
    public string $cookieSameSite = 'Lax';

    /**
     * Trusted reverse proxies and their client IP headers.
     *
     * @var array<string, string>
     */
    public array $proxyIPs = [];

    public bool $CSPEnabled = false;
}
