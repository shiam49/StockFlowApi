<?php

declare(strict_types=1);

use Makamay\StockFlow\Http\Api\Error\HttpErrorHandler;
use Makamay\StockFlow\Http\Api\Middleware\RejectInvalidJsonMiddleware;
use Makamay\StockFlow\Http\Api\Middleware\RequestLoggingMiddleware;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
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

/** @var LoggerInterface $logger */
$logger = $container->get(LoggerInterface::class);

// Register the routes from config/routes.php.
/** @var callable(App<ContainerInterface>): void $routes */
$routes = require __DIR__ . '/routes.php';
$routes($app);

// Middleware runs from the last added to the first added, so the error
// middleware goes last: it wraps everything and turns exceptions (for
// example "route not found") into JSON error responses via HttpErrorHandler.
// Error details are shown only in debug mode.

// Reject request bodies that are not a JSON object or array
$app->add(RejectInvalidJsonMiddleware::class);

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$errorMiddleware = $app->addErrorMiddleware($settings['app']['debug'], false, false);
$errorMiddleware->setDefaultErrorHandler(
    new HttpErrorHandler($app->getCallableResolver(), $app->getResponseFactory(), $logger),
);

// Added last, so it runs first and also sees error responses: logs one line
// per request and adds the X-Request-Id header.
$app->add(RequestLoggingMiddleware::class);

return $app;
