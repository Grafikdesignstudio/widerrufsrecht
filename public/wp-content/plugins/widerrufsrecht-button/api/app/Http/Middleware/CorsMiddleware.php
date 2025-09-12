<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Widerrufsrecht\Api\Support\Env;

class CorsMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);

        $allowedOrigins = Env::getArray('CORS_ORIGINS', ['*']);
        $origin = $request->getHeaderLine('Origin');

        // Check if origin is allowed
        $allowOrigin = '*';
        if (!in_array('*', $allowedOrigins) && $origin) {
            $allowOrigin = in_array($origin, $allowedOrigins) ? $origin : 'null';
        }

        return $response
            ->withHeader('Access-Control-Allow-Origin', $allowOrigin)
            ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization, X-Request-ID')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, PATCH, OPTIONS')
            ->withHeader('Access-Control-Allow-Credentials', 'true')
            ->withHeader('Access-Control-Max-Age', '86400');
    }
}
