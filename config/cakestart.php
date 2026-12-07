<?php

return [
    'Session' => [
        'defaults' => 'database',
        'timeout' => 43200,
        'handler' => [
            'engine' => 'DatabaseSession',
            'model' => 'CakeStart.Sessions',
        ],
        'ini' => [
            'session.cookie_lifetime' => 2592000,
            'session.gc_maxlifetime' => 2678400,
        ],
    ],

    'Auth' => [
        'loginMode' => 'personal', // standard | shared | personal; null = legacy loginKeyEnabled
        'loginKeyEnabled' => true, // legacy setting
        'throttle' => [
            'enabled' => true,
            'maxAttempts' => 10,
            'windowSeconds' => 900,
        ],
    ],

    'Dashboard' => [
        'notice' => null,
        'widgets' => [
            'statistics' => ['enabled' => true],
            'system' => ['enabled' => true],
            'links' => ['enabled' => true],
        ],
    ],

    'SectionCache' => [
        'enabled' => true,
        'ttl' => 86400, // Seconds; automatic invalidation does not depend on TTL.
    ],

    'Localization' => [
        'enabled' => false,
        'defaultLocale' => 'en',
        'locales' => [],
    ],

    'Sitemap' => [
        'changefreq' => 'monthly',
        'priority' => '0.5',
        'providers' => [],
    ],

    'Debug' => [
        'enabled' => false, // true = debug for everyone
        'userId' => null, // Only this user when enabled is false
    ],

    // Token-based visitor flags. See docs/configuration.md.
    'VisitorFlags' => [
        'enabled' => false,
        'queryParam' => 'token',
        'rules' => [],
    ],
];
