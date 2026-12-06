<?php

namespace Config;

use CodeIgniter\Config\Filters as BaseFilters;

class Filters extends BaseFilters
{
    public array $aliases = [
        'csrf'         => \CodeIgniter\Filters\CSRF::class,
        'toolbar'      => \CodeIgniter\Filters\DebugToolbar::class,
        'honeypot'     => \CodeIgniter\Filters\Honeypot::class,
        'invalidchars' => \CodeIgniter\Filters\InvalidChars::class,
        'secureheaders'=> \CodeIgniter\Filters\SecureHeaders::class,
        'forcehttps'   => \CodeIgniter\Filters\ForceHTTPS::class,
        'pagecache'    => \CodeIgniter\Filters\PageCache::class,
        'performance'  => \CodeIgniter\Filters\PerformanceMetrics::class,
    ];

    public array $globals = [
        'before' => ['csrf' => ['except' => ['api/telegram/webhook']]],
        // API responses must remain pure JSON. The Debug Toolbar appends HTML
        // to responses and breaks JSON parsing for fetch() clients.
        'after'  => [
            // Tambahkan header keamanan ke seluruh respons, termasuk API JSON.
            'secureheaders',
            // Toolbar appends HTML; exclude JSON API responses.
            'toolbar' => ['except' => ['api/*']],
        ],
    ];

    public array $methods = [];
    public array $filters = [];
}
