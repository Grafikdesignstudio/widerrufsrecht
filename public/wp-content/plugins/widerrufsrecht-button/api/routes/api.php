<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Widerrufsrecht\Api\Http\Controllers\LicenseController;
use Widerrufsrecht\Api\Http\Controllers\WebhookController;
use Widerrufsrecht\Api\Http\Controllers\AdminController;

return function (App $app) {
    // Root endpoint - redirect to admin
    $app->get('/', function (Request $request, Response $response) {
        return $response
            ->withStatus(302)
            ->withHeader('Location', '/admin');
    });

    // Health check endpoint (no auth required)
    $app->get('/health', function (Request $request, Response $response) {
        $response->getBody()->write(json_encode([
            'status'    => 'healthy',
            'timestamp' => date('c'),
            'service'   => 'widerruf-licensing-api',
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    });

    // Admin dashboard (basic auth required)
    $app->get('/admin', [AdminController::class, 'dashboard'])->setName('admin.dashboard');

    // API v1 routes
    $app->group('/v1', function ($group) {
        // License routes
        $group->post('/licenses', [LicenseController::class, 'create'])
            ->setName('licenses.create');

        $group->post('/licenses/revoke', [LicenseController::class, 'revoke'])
            ->setName('licenses.revoke');

        $group->post('/licenses/verify', [LicenseController::class, 'verify'])
            ->setName('licenses.verify');

        $group->post('/licenses/activate', [LicenseController::class, 'activate'])
            ->setName('licenses.activate');

        $group->get('/licenses/{key}', [LicenseController::class, 'show'])
            ->setName('licenses.show');

        // Webhook endpoint
        $group->post('/webhooks', [WebhookController::class, 'handle'])
            ->setName('webhooks.handle');
    });

    // Portal route (future implementation)
    $app->get('/portal/{key}/{token}', function (Request $request, Response $response, array $args) {
        // TODO: Implement license portal UI
        $response->getBody()->write(json_encode([
            'message'     => 'License portal not yet implemented',
            'license_key' => substr($args['key'], 0, 4) . '-****-****-' . substr($args['key'], -4),
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    })->setName('portal.show');

    // Catch-all 404
    $app->any('/{routes:.+}', function (Request $request, Response $response) {
        $response->getBody()->write(json_encode([
            'error'   => 'Not Found',
            'message' => 'The requested endpoint does not exist',
            'code'    => 'ENDPOINT_NOT_FOUND',
        ]));

        return $response
            ->withStatus(404)
            ->withHeader('Content-Type', 'application/json');
    });
};
