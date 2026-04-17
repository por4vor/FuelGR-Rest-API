<?php

require __DIR__ . '/../vendor/autoload.php';

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

// Create Slim app
$app = AppFactory::create();

// Detect base path dynamically so the app works in root and subdirectory deployments.
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$detectedBasePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
$app->setBasePath(($detectedBasePath === '' || $detectedBasePath === '.') ? '' : $detectedBasePath);

// Add error middleware
$app->addErrorMiddleware(true, true, true);

// Add JSON body parsing middleware
$app->addBodyParsingMiddleware();

// CORS middleware
$app->add(function (Request $request, $handler) {
	$response = $handler->handle($request);
	return $response
		->withHeader('Access-Control-Allow-Origin', '*')
		->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization')
		->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
});

// Handle preflight OPTIONS requests
$app->options('/{routes:.+}', function (Request $request, Response $response) {
	return $response;
});

// ==================== ROUTES ====================

// Station routes
$app->get('/stations', function (Request $request, Response $response) {
	$controller = new \App\Controllers\StationController();
	return $controller->getStations($request, $response);
});

$app->get('/stats', function (Request $request, Response $response) {
	$controller = new \App\Controllers\StationController();
	return $controller->getStats($request, $response);
});

$app->get('/stations/{id}/prices', function (Request $request, Response $response, array $args) {
	$controller = new \App\Controllers\StationController();
	return $controller->getPrices($request, $response, $args);
});

$app->get('/fueltypes', function (Request $request, Response $response) {
	$controller = new \App\Controllers\StationController();
	return $controller->getFuelTypes($request, $response);
});

// Auth routes
$app->post('/login', function (Request $request, Response $response) {
	$controller = new \App\Controllers\AuthController();
	return $controller->login($request, $response);
});

$app->post('/logout', function (Request $request, Response $response) {
	$controller = new \App\Controllers\AuthController();
	return $controller->logout($request, $response);
});

$app->get('/session', function (Request $request, Response $response) {
	$controller = new \App\Controllers\AuthController();
	return $controller->getSession($request, $response);
});

// Order routes
$app->post('/orders', function (Request $request, Response $response) {
	$controller = new \App\Controllers\OrderController();
	return $controller->create($request, $response);
});

$app->get('/orders', function (Request $request, Response $response) {
	$controller = new \App\Controllers\OrderController();
	return $controller->getOrders($request, $response);
});

$app->put('/orders/{id}/execute', function (Request $request, Response $response, array $args) {
	$controller = new \App\Controllers\OrderController();
	return $controller->execute($request, $response, $args);
});

$app->delete('/orders/{id}', function (Request $request, Response $response, array $args) {
	$controller = new \App\Controllers\OrderController();
	return $controller->delete($request, $response, $args);
});

// Price routes
$app->put('/prices', function (Request $request, Response $response) {
	$controller = new \App\Controllers\PriceController();
	return $controller->update($request, $response);
});

$app->get('/prices/my', function (Request $request, Response $response) {
	$controller = new \App\Controllers\PriceController();
	return $controller->getMyPrices($request, $response);
});

// Run the app
$app->run();
