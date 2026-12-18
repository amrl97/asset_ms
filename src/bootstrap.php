<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

function app_db(): Database
{
    static $db = null;

    if ($db instanceof Database) {
        return $db;
    }

    $db = new Database(
        host: (string) ($_ENV['DB_HOST'] ?? '127.0.0.1'),
        port: (int) ($_ENV['DB_PORT'] ?? 3306),
        database: (string) ($_ENV['DB_DATABASE'] ?? 'asset_ms'),
        username: (string) ($_ENV['DB_USERNAME'] ?? 'root'),
        password: (string) ($_ENV['DB_PASSWORD'] ?? 'mysql@3306')
    );

    return $db;
}

function app_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $pdo = app_db()->connect();

    return $pdo;
}

/**
 * Load application settings from config/settings.json (if present).
 * Returns an associative array of settings merged with defaults.
 */
function app_settings(): array
{
    static $settings = null;

    if ($settings !== null) {
        return $settings;
    }

    $defaults = [
        'company_code' => 'COMP',
        'default_location_id' => 1,
        'default_category_id' => 0,
        'specs_type' => 'varchar',
        'site_name' => 'Asset Management System',
    ];

    $path = __DIR__ . '/../config/settings.json';
    if (is_readable($path)) {
        $raw = file_get_contents($path);
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $settings = array_merge($defaults, $decoded);
        } else {
            $settings = $defaults;
        }
    } else {
        $settings = $defaults;
    }

    // Define convenient constants if not already defined
    if (!defined('COMPANY_CODE')) {
        define('COMPANY_CODE', (string) $settings['company_code']);
    }
    if (!defined('DEFAULT_LOCATION_ID')) {
        define('DEFAULT_LOCATION_ID', (int) $settings['default_location_id']);
    }
    if (!defined('DEFAULT_CATEGORY_ID')) {
        define('DEFAULT_CATEGORY_ID', (int) $settings['default_category_id']);
    }
    if (!defined('SPECS_TYPE')) {
        define('SPECS_TYPE', (string) $settings['specs_type']);
    }
    if (!defined('SITE_NAME')) {
        define('SITE_NAME', (string) $settings['site_name']);
    }

    return $settings;
}
