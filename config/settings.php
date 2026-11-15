<?php

declare(strict_types=1);

use Monolog\Level;

/**
 * Application settings, built from environment variables.
 *
 * bootstrap.php has already validated the variables, so this file only
 * converts them to the right PHP types (int, bool, enum) in one place.
 */

$env = static function (string $name): string {
    $value = $_ENV[$name] ?? $_SERVER[$name] ?? null;

    if (!is_string($value)) {
        throw new RuntimeException(sprintf('Environment variable "%s" is not set.', $name));
    }

    return $value;
};

$debug = filter_var($env('APP_DEBUG'), FILTER_VALIDATE_BOOL);

return [
    'app' => [
        'env' => $env('APP_ENV'),
        'debug' => $debug,
    ],
    'db' => [
        'host' => $env('DB_HOST'),
        'port' => (int) $env('DB_PORT'),
        'name' => $env('DB_NAME'),
        'user' => $env('DB_USER'),
        'password' => $env('DB_PASSWORD'),
    ],
    'redis' => [
        'host' => $env('REDIS_HOST'),
        'port' => (int) $env('REDIS_PORT'),
    ],
    'logger' => [
        'name' => 'stockflow',
        'stream' => $env('LOG_STREAM'),
        // Debug messages only in debug mode; otherwise "info" and above.
        'level' => $debug ? Level::Debug : Level::Info,
    ],
];
