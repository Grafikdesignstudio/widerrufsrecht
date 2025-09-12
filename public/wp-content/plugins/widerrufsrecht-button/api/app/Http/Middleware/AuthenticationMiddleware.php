<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Http\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LoggerInterface;
use Slim\Exception\HttpUnauthorizedException;
use Widerrufsrecht\Api\Domain\ApiKeys\ApiKeyService;

class AuthenticationMiddleware implements MiddlewareInterface
{
    private const PUBLIC_ENDPOINTS = [
        '/health',
        '/v1/webhooks', // Webhooks use HMAC authentication
    ];

    public function __construct(
        private ApiKeyService $apiKeyService,
        private LoggerInterface $logger
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();

        // Skip auth for public endpoints
        if ($this->isPublicEndpoint($path)) {
            return $handler->handle($request);
        }

        // Extract Bearer token
        $authHeader = $request->getHeaderLine('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            $this->logger->warning('Missing or invalid Authorization header', [
                'path' => $path,
                'ip'   => $this->getClientIp($request),
            ]);

            throw new HttpUnauthorizedException($request, 'Missing or invalid Authorization header');
        }

        $token = substr($authHeader, 7);

        try {
            $apiKey = $this->apiKeyService->validateToken($token);

            // Add API key info to request attributes
            $request = $request
                ->withAttribute('api_key', $apiKey)
                ->withAttribute('api_key_type', $apiKey['type'])
                ->withAttribute('api_key_scopes', json_decode($apiKey['scopes'], true) ?? []);

            $this->logger->info('API request authenticated', [
                'api_key_name' => $apiKey['name'],
                'api_key_type' => $apiKey['type'],
                'path'         => $path,
                'method'       => $request->getMethod(),
            ]);

            return $handler->handle($request);
        } catch (\Exception $e) {
            $this->logger->warning('API authentication failed', [
                'error' => $e->getMessage(),
                'path'  => $path,
                'ip'    => $this->getClientIp($request),
            ]);

            throw new HttpUnauthorizedException($request, 'Invalid API key');
        }
    }

    private function isPublicEndpoint(string $path): bool
    {
        foreach (self::PUBLIC_ENDPOINTS as $endpoint) {
            if ($path === $endpoint || str_starts_with($path, $endpoint)) {
                return true;
            }
        }

        return false;
    }

    private function getClientIp(ServerRequestInterface $request): string
    {
        $serverParams = $request->getServerParams();

        return $serverParams['HTTP_X_FORWARDED_FOR'] ??
               $serverParams['HTTP_X_REAL_IP'] ??
               $serverParams['REMOTE_ADDR'] ??
               'unknown';
    }
}
