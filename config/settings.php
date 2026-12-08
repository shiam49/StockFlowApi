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

// Tests use their own database (DB_TEST_NAME), never the development data.
$databaseName = $env('DB_NAME');

if ($env('APP_ENV') === 'test') {
    $databaseName = $env('DB_TEST_NAME');

    if ($databaseName === $env('DB_NAME')) {
        throw new RuntimeException('DB_TEST_NAME must not be the same as DB_NAME.');
    }
}

return [
    'app' => [
        'env' => $env('APP_ENV'),
        'debug' => $debug,
    ],
    'db' => [
        'host' => $env('DB_HOST'),
        'port' => (int) $env('DB_PORT'),
        'name' => $databaseName,
        'user' => $env('DB_USER'),
        'password' => $env('DB_PASSWORD'),
    ],
    'redis' => [
        'host' => $env('REDIS_HOST'),
        'port' => (int) $env('REDIS_PORT'),
        // phpunit.xml.dist sets 1 for tests, so they never touch the dev cache.
        'database' => (int) $env('REDIS_DATABASE'),
        'prefix' => $env('REDIS_PREFIX'),
    ],
    'jwt' => [
        // Signs and verifies access tokens (HS256).
        'secret' => $env('JWT_SECRET'),
        // How long an access token is valid.
        'ttl_seconds' => (int) $env('JWT_TTL_SECONDS'),
    ],
    'refresh_tokens' => [
        // How long a refresh token is valid; each refresh gives a new one.
        'ttl_seconds' => (int) $env('REFRESH_TOKEN_TTL_SECONDS'),
    ],
    'rate_limits' => [
        // Requests per client IP in each window, for the public auth endpoints.
        'window_seconds' => 60,
        'login' => (int) $env('RATE_LIMIT_LOGIN'),
        'register' => (int) $env('RATE_LIMIT_REGISTER'),
        'token_refresh' => (int) $env('RATE_LIMIT_TOKEN_REFRESH'),
    ],
    'logger' => [
        'name' => 'stockflow',
        'stream' => $env('LOG_STREAM'),
        // Debug messages only in debug mode; otherwise "info" and above.
        'level' => $debug ? Level::Debug : Level::Info,
    ],
];
