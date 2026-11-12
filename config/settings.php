<?php

declare(strict_types=1);

/**
 * Application settings, built from environment variables.
 *
 * bootstrap.php has already validated the variables, so this file only
 * converts them to the right PHP types (int, bool) in one place.
 */

$env = static function (string $name): string {
    $value = $_ENV[$name] ?? $_SERVER[$name] ?? null;

    if (!is_string($value)) {
        throw new RuntimeException(sprintf('Environment variable "%s" is not set.', $name));
    }

    return $value;
};

return [
    'app' => [
        'env' => $env('APP_ENV'),
        'debug' => filter_var($env('APP_DEBUG'), FILTER_VALIDATE_BOOL),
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
];
