<?php

declare(strict_types=1);

use Slim\App;
use Widerrufsrecht\Api\Http\Middleware\AuthenticationMiddleware;
use Widerrufsrecht\Api\Http\Middleware\CorsMiddleware;
use Widerrufsrecht\Api\Http\Middleware\JsonBodyParserMiddleware;
use Widerrufsrecht\Api\Http\Middleware\RateLimitMiddleware;
use Widerrufsrecht\Api\Http\Middleware\RequestIdMiddleware;

return function (App $app) {
    // Add global middleware (order matters - last added = first executed)
    $app->add(AuthenticationMiddleware::class);
    $app->add(RateLimitMiddleware::class);
    $app->add(CorsMiddleware::class);
    $app->add(JsonBodyParserMiddleware::class);
    $app->add(RequestIdMiddleware::class);

    // Add Slim's built-in routing middleware
    $app->addRoutingMiddleware();
};
