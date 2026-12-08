<?php

declare(strict_types=1);

use DI\ContainerBuilder;
use Dotenv\Dotenv;

/**
 * Loads the environment and returns the dependency injection container.
 * Every entry point (public/index.php, bin/console, tests) starts here.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

// Load .env if it exists. Real environment variables (e.g. in production)
// take priority, so the file is optional.
$dotenv = Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

// Fail fast with a clear message when configuration is missing or invalid.
$dotenv->required('APP_ENV')->allowedValues(['dev', 'test', 'prod']);
$dotenv->required('APP_DEBUG')->isBoolean();
$dotenv->required(['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'REDIS_HOST', 'REDIS_PREFIX', 'LOG_STREAM'])->notEmpty();
$dotenv->required(['DB_PORT', 'REDIS_PORT', 'REDIS_DATABASE'])->isInteger();

// HS256 needs a key of at least 256 bits (32 bytes).
$dotenv->required('JWT_SECRET')->notEmpty()->assert(
    static fn(?string $secret): bool => strlen((string) $secret) >= 32,
    'must be at least 32 bytes long (generate one with: openssl rand -base64 32)',
);
$dotenv->required(['JWT_TTL_SECONDS', 'REFRESH_TOKEN_TTL_SECONDS'])->isInteger()->assert(
    static fn(?string $seconds): bool => (int) $seconds > 0,
    'must be greater than 0',
);

// Requests per client IP per minute (see RateLimitMiddleware).
$dotenv->required(['RATE_LIMIT_LOGIN', 'RATE_LIMIT_REGISTER', 'RATE_LIMIT_TOKEN_REFRESH'])->isInteger()->assert(
    static fn(?string $limit): bool => (int) $limit > 0,
    'must be greater than 0',
);

// The test suite needs the name of its own database.
if (($_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? null) === 'test') {
    $dotenv->required('DB_TEST_NAME')->notEmpty();
}

// Build the container from the definitions in config/.
$containerBuilder = new ContainerBuilder();
$containerBuilder->addDefinitions(__DIR__ . '/definitions.php');

return $containerBuilder->build();
