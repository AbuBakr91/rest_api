<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\DI\Container;
use Dotenv\Dotenv;
use FastRoute\Dispatcher;

$dotenv = Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

$container = new Container();

$dispatcher = require __DIR__ . '/../config/routes.php';

$httpMethod = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];

if (false !== $pos = strpos($uri, '?')) {
    $uri = substr($uri, 0, $pos);
}
$uri = rawurldecode($uri);

$routeInfo = $dispatcher->dispatch($httpMethod, $uri);

header('Content-Type: application/json; charset=utf-8');

switch ($routeInfo[0]) {
    case Dispatcher::NOT_FOUND:
        http_response_code(404);
        echo json_encode(['error' => 'Endpoint not found']);
        break;
        
    case Dispatcher::METHOD_NOT_ALLOWED:
        $allowedMethods = $routeInfo[1];
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed', 'allowed' => $allowedMethods]);
        break;
        
    case Dispatcher::FOUND:
        $handler = $routeInfo[1];
        $vars = $routeInfo[2];
        
        try {
            [$controllerClass, $method] = $handler;
            $controller = $container->get($controllerClass);
            
            $requestData = [];
            if (in_array($httpMethod, ['POST', 'PUT', 'PATCH'])) {
                $requestData = json_decode(file_get_contents('php://input'), true) ?? [];
            }
            
            $response = $controller->$method($vars, $requestData, $_GET);
            
            http_response_code($response['status'] ?? 200);
            echo json_encode($response['data'] ?? $response);
            
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                'error' => 'Internal server error',
                'message' => $_ENV['APP_DEBUG'] ?? false ? $e->getMessage() : 'Something went wrong'
            ]);
        }
        break;
}