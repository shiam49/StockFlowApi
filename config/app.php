<?php

declare(strict_types=1);

use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Factory\AppFactory;

/**
 * Creates the Slim application: container, middleware and routes.
 * Used by public/index.php and by the HTTP tests.
 */

$container = require __DIR__ . '/bootstrap.php';

if (!$container instanceof ContainerInterface) {
    throw new RuntimeException('config/bootstrap.php must return a container.');
}

$app = AppFactory::createFromContainer($container);

/** @var array{app: array{debug: bool}} $settings */
$settings = $container->get('settings');

// Register the routes from config/routes.php.
/** @var callable(App<ContainerInterface>): void $routes */
$routes = require __DIR__ . '/routes.php';
$routes($app);

// Middleware runs from the last added to the first added, so the error
// middleware goes last: it wraps everything and turns exceptions (for
// example "route not found") into HTTP responses. Error details are shown
// only in debug mode. Logging is turned on once a logger is added.

// Decodes JSON request bodies, so actions read them with
// $request->getParsedBody() instead of decoding them themselves.
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->addErrorMiddleware($settings['app']['debug'], false, false);

return $app;
