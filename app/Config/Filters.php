<?php

namespace Config;

use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;
use App\Filters\AuthFilter;
use App\Filters\RoleFilter;

class Filters extends BaseFilters
{
    /** @var array<string, class-string|list<class-string>> */
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        // Aplikasi Grosir Bu Dewi
        'auth'          => AuthFilter::class,
        'role'          => RoleFilter::class,
    ];

    /** @var array<string, array<string, list<string>>> */
    public array $required = [
        'before' => [
            'forcehttps',   // hanya aktif jika App::$forceGlobalSecureRequests = true
            'pagecache',
        ],
        'after' => [
            'pagecache',
            'performance',
            'toolbar',
        ],
    ];

    /** Filter global: CSRF untuk semua form POST. JANGAN taruh 'auth' di sini (akan ikut menjaga /login -> loop). */
    public array $globals = [
        'before' => ['csrf'],
        'after'  => [],
    ];

    public array $methods = [];
    public array $filters = [];
}
