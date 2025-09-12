<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Ramsey\Uuid\Uuid;

class RequestIdMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Generate unique request ID
        $requestId = $request->getHeaderLine('X-Request-ID') ?: Uuid::uuid4()->toString();

        // Add to request attributes for controllers/services
        $request = $request->withAttribute('request_id', $requestId);

        // Process request
        $response = $handler->handle($request);

        // Add request ID to response header
        return $response->withHeader('X-Request-ID', $requestId);
    }
}
