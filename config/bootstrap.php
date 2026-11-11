<?php

declare(strict_types=1);

use Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

// Load .env if it exists. Real environment variables (e.g. in production)
// take priority, so the file is optional.
$dotenv = Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

// Fail fast with a clear message when configuration is missing or invalid.
$dotenv->required('APP_ENV')->allowedValues(['dev', 'test', 'prod']);
$dotenv->required('APP_DEBUG')->isBoolean();
$dotenv->required(['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD', 'REDIS_HOST'])->notEmpty();
$dotenv->required(['DB_PORT', 'REDIS_PORT'])->isInteger();
