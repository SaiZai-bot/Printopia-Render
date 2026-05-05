<?php

namespace Config;

use App\Filters\AdminAuthFilter;
use App\Filters\EmployeeAuthFilter;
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

class Filters extends BaseFilters
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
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
        'adminAuth'     => AdminAuthFilter::class,
        'employeeAuth'  => EmployeeAuthFilter::class,
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special. They are applied before and after
     * other kinds of filters, and always applied even if a route does not exist.
     *
     * Filters set by default provide framework functionality. If removed,
     * those functions will no longer work.
     *
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'forcehttps', // Force Global Secure Requests
            // 'pagecache',  // Web Page Caching
        ],
        'after' => [
            // 'pagecache',   // Web Page Caching
            // 'performance', // Performance Metrics
            // 'toolbar',     // Debug Toolbar
        ],
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array{
     *     before: array<string, array{except: list<string>|string}>|list<string>,
     *     after: array<string, array{except: list<string>|string}>|list<string>
     * }
     */
    public array $globals = [
        'before' => [
            // 'honeypot',
            // 'csrf',
            'csrf' => ['except' => [
                'admin/gallery/save_to_db', 
                'printopia/admin/gallery/save_to_db',
                'Printopia/admin/gallery/save_to_db',
                'admin/inventory/save',
                'admin/inventory/delete/*',
                'admin/account/save',
                'admin/account/delete/*',
                'admin/discount/save',
                'admin/discount/delete/*',
                'admin/discount/save-shipping',
                'printopia/admin/inventory/save',
                'printopia/admin/inventory/delete/*',
                'printopia/admin/account/save',
                'printopia/admin/account/delete/*',
                'printopia/admin/discount/save',
                'printopia/admin/discount/delete/*',
                'printopia/admin/discount/save-shipping',
                'Printopia/admin/inventory/save',
                'Printopia/admin/inventory/delete/*',
                'Printopia/admin/account/save',
                'Printopia/admin/account/delete/*',
                'Printopia/admin/discount/save',
                'Printopia/admin/discount/delete/*',
                'Printopia/admin/discount/save-shipping',
                'trello-task/proxy',
                'trello-task/task_status/*',
                'designs/delete/*',
                'designs/save_info',
                'api/*',
                'printopia/api/*',
                'Printopia/api/*',
                'chat/send',
                'admin/send_admin_reply',
            ]
                      ], // Exclude CSRF for these routes
            // 'invalidchars',
        ],
        'after' => [
            // 'honeypot',
            // 'secureheaders',
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'POST' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [
        'adminAuth' => [
            'before' => [
                'admin',
                'admin/*',
                'printopia/admin',
                'printopia/admin/*',
                'Printopia/admin',
                'Printopia/admin/*',
            ],
            'except' => [
                'debug/*',
                'admin/order/list',  // Allow reading orders without full admin auth
            ]
        ],
        'employeeAuth' => [
            'before' => [
                'employee',
                'employee/*',
                'printopia/employee',
                'printopia/employee/*',
                'Printopia/employee',
                'Printopia/employee/*',
                'trello-task/*',
                'printopia/trello-task/*',
                'Printopia/trello-task/*',
            ],
        ],
    ];
}
