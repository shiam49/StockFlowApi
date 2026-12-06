<?php

declare(strict_types=1);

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
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

/**
 * Route definitions, grouped by API version.
 */

return function (App $app): void {
    // REST API version 1
    $app->group('/v1', function (RouteCollectorProxy $group): void {
        $group->get('/health', HealthAction::class);
        $group->post('/register', RegisterAction::class);
        $group->post('/login', LoginAction::class);
        $group->post('/token/refresh', RefreshTokenAction::class);
        $group->post('/logout', LogoutAction::class);
        $group->post('/categories', CreateCategoryAction::class);
        $group->post('/customers', CreateCustomerAction::class);
        $group->get('/orders', ListOrdersAction::class);
        $group->post('/orders', CreateOrderAction::class);
        $group->get('/orders/{id}', GetOrderAction::class);
        $group->post('/orders/{id}/place', PlaceOrderAction::class);
        $group->post('/orders/{id}/pay', PayOrderAction::class);
        $group->post('/orders/{id}/ship', ShipOrderAction::class);
        $group->post('/orders/{id}/cancel', CancelOrderAction::class);
        $group->get('/products', ListProductsAction::class);
        $group->post('/products', CreateProductAction::class);
        $group->get('/products/{id}', GetProductAction::class);
        $group->patch('/products/{id}', UpdateProductAction::class);
        $group->delete('/products/{id}', DeleteProductAction::class);
        $group->post('/products/{id}/activate', ActivateProductAction::class);
        $group->get('/products/{id}/stock', GetStockAction::class);
        $group->post('/products/{id}/stock-movements', AdjustStockAction::class);
    });
};
