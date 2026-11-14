<?php

declare(strict_types=1);

use Slim\App;
use Slim\Routing\RouteCollectorProxy;

/**
 * Route definitions, grouped by API version.
 * Loaded by config/app.php, as in the official Slim Skeleton.
 *
 * The closures are not static on purpose: Slim binds route closures to the
 * container, which PHP does not allow for static closures.
 */

return function (App $app): void {
    // REST API version 1
    $app->group('/v1', function (RouteCollectorProxy $group): void {
        // Endpoints are added here, starting with GET /v1/health.
    });
};
