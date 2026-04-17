<?php

namespace App\Routes;

use App\Controllers\AuthController;
use App\Controllers\StationController;
use App\Controllers\PriceController;
use App\Controllers\OrderController;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ApiRoutes {
    
    public static function register($app) {
        // ==================== ROOT ROUTE ====================
        $app->get('/', function (Request $request, Response $response) {
            $response->getBody()->write(json_encode([
                'message' => 'Welcome to Fuel Station API',
                'version' => '1.0',
                'endpoints' => [
                    'auth' => '/auth/login, /auth/logout, /auth/session',
                    'stations' => '/stations, /stats, /stations/{id}/prices, /fueltypes',
                    'prices' => '/prices, /prices/my',
                    'orders' => '/orders, /orders/{id}/execute, /orders/{id}'
                ]
            ]));
            return $response->withHeader('Content-Type', 'application/json');
        });

        // ==================== AUTH ROUTES ====================
        $app->post('/auth/login', AuthController::class . ':login');
        $app->post('/auth/logout', AuthController::class . ':logout');
        $app->get('/auth/session', AuthController::class . ':getSession');

        // ==================== STATION ROUTES ====================
        $app->get('/stations', StationController::class . ':getStations');
        $app->get('/stats', StationController::class . ':getStats');
        $app->get('/stations/{id}/prices', StationController::class . ':getPrices');
        $app->get('/fueltypes', StationController::class . ':getFuelTypes');

        // ==================== PRICE ROUTES ====================
        $app->put('/prices', PriceController::class . ':update');
        $app->get('/prices/my', PriceController::class . ':getMyPrices');

        // ==================== ORDER ROUTES ====================
        $app->post('/orders', OrderController::class . ':create');
        $app->get('/orders', OrderController::class . ':getOrders');
        $app->put('/orders/{id}/execute', OrderController::class . ':execute');
        $app->delete('/orders/{id}', OrderController::class . ':delete');
    }
}
