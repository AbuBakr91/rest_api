<?php

declare(strict_types=1);

use App\Controller\ProductController;
use App\Controller\CategoryController;
use FastRoute\RouteCollector;

return FastRoute\simpleDispatcher(function(RouteCollector $route) {
    $route->addRoute('GET', '/products', [ProductController::class, 'index']);
    $route->addRoute('GET', '/products/{id:\d+}', [ProductController::class, 'show']);
    $route->addRoute('POST', '/products', [ProductController::class, 'store']);
    $route->addRoute('PUT', '/products/{id:\d+}', [ProductController::class, 'update']);
    $route->addRoute('DELETE', '/products/{id:\d+}', [ProductController::class, 'delete']);
    
    $route->addRoute('GET', '/categories', [CategoryController::class, 'index']);
    $route->addRoute('GET', '/categories/{id:\d+}', [CategoryController::class, 'show']);
    $route->addRoute('POST', '/categories', [CategoryController::class, 'store']);
    $route->addRoute('PUT', '/categories/{id:\d+}', [CategoryController::class, 'update']);
    $route->addRoute('DELETE', '/categories/{id:\d+}', [CategoryController::class, 'delete']);
    
    $route->addRoute('GET', '/health', function() {
        return ['status' => 200, 'data' => ['status' => 'ok', 'timestamp' => time()]];
    });
});