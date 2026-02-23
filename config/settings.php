<?php

/**
 * Application settings.
 *
 * Infrastructure settings (secrets, DB, JWT, paths) are loaded from
 * environment variables. All other runtime settings are managed via the
 * admin dashboard (site_settings table) with env-based fallback.
 *
 * Environment variables:
 * - APP_ENV: development or production (default: "production")
 * - APP_SECRET: Secret key for encryption (required)
 * - DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS: Database connection
 * - JWT_SECRET: JWT signing secret (required)
 * - JWT_EXPIRY: JWT token expiry in seconds (default: 3600)
 * - JWT_REFRESH_EXPIRY: Refresh token expiry in seconds (default: 2592000)
 * - GEOIP_DB_PATH: Path to MaxMind GeoLite2 database
 */

$env = fn (string $key, mixed $default = null): mixed => $_ENV[$key] ?? getenv($key) ?: $default;

$settings = [];

// Application (runtime settings are managed via admin dashboard / site_settings table)
$settings['app'] = [
    'name' => 'MyShortener',
    'url' => 'http://localhost',
    'url_mode' => 'ROOT',
    'short_prefix' => '/s',
    'env' => $env('APP_ENV', 'production'),
    'secret' => $env('APP_SECRET', 'changeme_32char_random_string'),
    'short_code_length' => 6,
    'anonymous_shortening' => true,
    'require_email_verify' => false,
];

// Error handling
$settings['error'] = [
    'display_error_details' => $settings['app']['env'] === 'development',
    'log_errors' => true,
    'log_error_details' => true,
];

// Database
$settings['db'] = [
    'host' => $env('DB_HOST', 'localhost'),
    'port' => (int) $env('DB_PORT', 3306),
    'database' => $env('DB_NAME', 'shortener'),
    'username' => $env('DB_USER', 'shortener'),
    'password' => $env('DB_PASS', ''),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'flags' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ],
];

// JWT
$settings['jwt'] = [
    'secret' => $env('JWT_SECRET', 'changeme_jwt_secret'),
    'expiry' => (int) $env('JWT_EXPIRY', 3600),
    'refresh_expiry' => (int) $env('JWT_REFRESH_EXPIRY', 2592000),
    'issuer' => $settings['app']['url'],
];

// Session
$settings['session'] = [
    'name' => 'app_session',
    'lifetime' => 7200,
    'path' => '/',
    'domain' => '',
    'secure' => $settings['app']['env'] === 'production',
    'httponly' => true,
    'samesite' => 'Lax',
    'cache_limiter' => 'nocache',
];

// Twig
$settings['twig'] = [
    'path' => dirname(__DIR__) . '/templates',
    'cache' => $settings['app']['env'] === 'production' ? dirname(__DIR__) . '/tmp/twig' : false,
    'debug' => $settings['app']['env'] === 'development',
    'auto_reload' => true,
];

// Mail (managed via admin dashboard / site_settings table; these are boot-time fallbacks)
$settings['mail'] = [
    'driver' => 'log',
    'from_address' => 'noreply@localhost',
    'from_name' => $settings['app']['name'],
    'smtp' => [
        'host' => '',
        'port' => 587,
        'username' => '',
        'password' => '',
        'encryption' => 'tls',
        'verify_peer' => true,
        'allow_self_signed' => false,
    ],
    'sendgrid' => [
        'api_key' => '',
    ],
    'postal' => [
        'api_url' => '',
        'api_key' => '',
    ],
];

// GeoIP
$settings['geoip'] = [
    'db_path' => $env('GEOIP_DB_PATH', dirname(__DIR__) . '/data/GeoLite2-City.mmdb'),
];

// Rate limiting
$settings['rate_limit'] = [
    'driver' => 'db',
    'anonymous_create' => 10,
    'authenticated_create' => 500,
    'api_requests' => 500,
    'login_attempts' => 10,
    'login_window_minutes' => 10,
    'password_reset' => 3,
    'password_reset_window_minutes' => 60,
];

// Logging (managed via admin dashboard / site_settings table; these are boot-time fallbacks)
$settings['logger'] = [
    'name' => strtolower(str_replace(' ', '_', $settings['app']['name'])),
    'level' => 'info',
    'channel' => 'stack',
    'path' => dirname(__DIR__) . '/storage/logs',
    'daily_days' => 14,
    'channels' => $settings['app']['env'] === 'production'
        ? ['daily', 'stderr']
        : ['daily', 'stderr'],
    'graylog' => [
        'host' => '',
        'port' => 12201,
        'transport' => 'udp',
        'facility' => 'shortener',
    ],
];

// Console commands
$settings['commands'] = [
    \App\Console\CleanupCommand::class,
    \App\Console\SetupCommand::class,
    \App\Console\GenerateDocsCommand::class,
];

// Reserved short codes
$settings['reserved_codes'] = [
    'api', 'admin', 'login', 'register', 'dashboard', 'assets',
    'qr', 'health', 'docs', 'logout', 'settings', 'profile',
];

return $settings;
