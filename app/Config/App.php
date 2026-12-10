<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class App extends BaseConfig
{
    public string $baseURL = 'http://localhost:8080/';

    /**
     * During first-run setup .env does not contain app.baseURL yet.
     * Derive the request origin so the setup form and redirects stay on
     * the new domain instead of falling back to localhost.
     */
    public function __construct()
    {
        parent::__construct();

        if (trim((string) env('app.baseURL', '')) !== '') {
            return;
        }

        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        if (! preg_match('/^[A-Za-z0-9.-]+(?::[0-9]{1,5})?$/', $host)) {
            $host = 'localhost';
        }

        $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
        $https = $forwardedProto === 'https'
            || (! empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off');
        $scheme = $https ? 'https' : 'http';
        $this->baseURL = $scheme . '://' . $host . '/';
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
