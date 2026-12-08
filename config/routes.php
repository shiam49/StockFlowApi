<?php

declare(strict_types=1);

use Makamay\StockFlow\Domain\User\Role;
use Makamay\StockFlow\Http\Api\Action\ActivateProductAction;
use Makamay\StockFlow\Http\Api\Action\AdjustStockAction;
use Makamay\StockFlow\Http\Api\Action\CancelOrderAction;
use Makamay\StockFlow\Http\Api\Action\CreateCategoryAction;
use Makamay\StockFlow\Http\Api\Action\CreateCustomerAction;
use Makamay\StockFlow\Http\Api\Action\CreateOrderAction;
use Makamay\StockFlow\Http\Api\Action\CreateProductAction;
use Makamay\StockFlow\Http\Api\Action\DeleteProductAction;
use Makamay\StockFlow\Http\Api\Action\GetOrderAction;
use Makamay\StockFlow\Http\Api\Action\GetProductAction;
use Makamay\StockFlow\Http\Api\Action\GetStockAction;
use Makamay\StockFlow\Http\Api\Action\HealthAction;
use Makamay\StockFlow\Http\Api\Action\ListOrdersAction;
use Makamay\StockFlow\Http\Api\Action\ListProductsAction;
use Makamay\StockFlow\Http\Api\Action\LoginAction;
use Makamay\StockFlow\Http\Api\Action\LogoutAction;
use Makamay\StockFlow\Http\Api\Action\PayOrderAction;
use Makamay\StockFlow\Http\Api\Action\PlaceOrderAction;
use Makamay\StockFlow\Http\Api\Action\RefreshTokenAction;
use Makamay\StockFlow\Http\Api\Action\RegisterAction;
use Makamay\StockFlow\Http\Api\Action\ShipOrderAction;
use Makamay\StockFlow\Http\Api\Action\UpdateProductAction;
use Makamay\StockFlow\Http\Api\Middleware\AuthenticationMiddleware;
use Makamay\StockFlow\Http\Api\Middleware\RequireRoleMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

/**
 * Route definitions, grouped by API version and by who may call them.
 */

return function (App $app): void {
    // REST API version 1
    $app->group('/v1', function (RouteCollectorProxy $v1): void {
        // Public: no access token needed.
        $v1->get('/health', HealthAction::class);
        $v1->post('/register', RegisterAction::class)->add('rate_limit.register');
        $v1->post('/login', LoginAction::class)->add('rate_limit.login');
        $v1->post('/token/refresh', RefreshTokenAction::class)->add('rate_limit.token_refresh');
        $v1->post('/logout', LogoutAction::class);
        $v1->get('/products', ListProductsAction::class);
        $v1->get('/products/{id}', GetProductAction::class);

        // Any logged-in user (customer or admin).
        $v1->group('', function (RouteCollectorProxy $group): void {
            $group->get('/orders', ListOrdersAction::class);
            $group->post('/orders', CreateOrderAction::class);
            $group->get('/orders/{id}', GetOrderAction::class);
            $group->post('/orders/{id}/place', PlaceOrderAction::class);
            $group->post('/orders/{id}/cancel', CancelOrderAction::class);
        })->add(AuthenticationMiddleware::class);

        // Admins only. Slim runs the last added middleware first:
        // authentication (401), then the role check (403).
        $v1->group('', function (RouteCollectorProxy $group): void {
            $group->post('/categories', CreateCategoryAction::class);
            $group->post('/customers', CreateCustomerAction::class);
            $group->post('/products', CreateProductAction::class);
            $group->patch('/products/{id}', UpdateProductAction::class);
            $group->delete('/products/{id}', DeleteProductAction::class);
            $group->post('/products/{id}/activate', ActivateProductAction::class);
            $group->get('/products/{id}/stock', GetStockAction::class);
            $group->post('/products/{id}/stock-movements', AdjustStockAction::class);
            $group->post('/orders/{id}/pay', PayOrderAction::class);
            $group->post('/orders/{id}/ship', ShipOrderAction::class);
        })
            ->add(new RequireRoleMiddleware(Role::Admin))
            ->add(AuthenticationMiddleware::class);
    });
};
