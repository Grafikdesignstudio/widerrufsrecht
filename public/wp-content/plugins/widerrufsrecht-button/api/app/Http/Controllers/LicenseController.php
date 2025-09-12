<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Http\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Log\LoggerInterface;
use Widerrufsrecht\Api\Domain\ApiKeys\ApiKeyService;
use Widerrufsrecht\Api\Domain\Licenses\LicenseService;

class LicenseController
{
    public function __construct(
        private LicenseService $licenseService,
        private ApiKeyService $apiKeyService,
        private LoggerInterface $logger
    ) {
    }

    public function create(Request $request, Response $response): Response
    {
        try {
            // Check API key scope
            $apiKey = $request->getAttribute('api_key');
            $this->apiKeyService->validateScope($apiKey, 'create');

            $data = $request->getParsedBody();

            if (!is_array($data)) {
                return $this->jsonError($response, 'Invalid JSON body', 'INVALID_BODY', 400);
            }

            // Validate required fields
            $required = ['plan', 'customer_email', 'duration_months'];
            foreach ($required as $field) {
                if (!isset($data[$field])) {
                    return $this->jsonError($response, "Missing required field: {$field}", 'MISSING_FIELD', 400);
                }
            }

            // Set defaults
            $data['auto_renew'] ??= true;
            $data['duration_months'] = (int) $data['duration_months'];

            $license = $this->licenseService->createLicense($data);

            return $this->jsonSuccess($response, $license, 201);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($response, $e->getMessage(), 'VALIDATION_ERROR', 400);
        } catch (\Exception $e) {
            $this->logger->error('License creation failed', [
                'error' => $e->getMessage(),
                'data'  => $data ?? null,
            ]);

            return $this->jsonError($response, 'Internal server error', 'INTERNAL_ERROR', 500);
        }
    }

    public function revoke(Request $request, Response $response): Response
    {
        try {
            // Check API key scope
            $apiKey = $request->getAttribute('api_key');
            $this->apiKeyService->validateScope($apiKey, 'revoke');

            $data = $request->getParsedBody();

            if (!is_array($data) || !isset($data['license_key'])) {
                return $this->jsonError($response, 'Missing license_key field', 'MISSING_FIELD', 400);
            }

            $reason = $data['reason'] ?? 'manual';
            $result = $this->licenseService->revokeLicense($data['license_key'], $reason);

            return $this->jsonSuccess($response, $result);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($response, $e->getMessage(), 'VALIDATION_ERROR', 400);
        } catch (\RuntimeException $e) {
            return $this->jsonError($response, $e->getMessage(), 'OPERATION_FAILED', 400);
        } catch (\Exception $e) {
            $this->logger->error('License revocation failed', [
                'error'       => $e->getMessage(),
                'license_key' => isset($data['license_key']) ? substr($data['license_key'], 0, 8) . '...' : 'unknown',
            ]);

            return $this->jsonError($response, 'Internal server error', 'INTERNAL_ERROR', 500);
        }
    }

    public function verify(Request $request, Response $response): Response
    {
        try {
            // Check API key scope
            $apiKey = $request->getAttribute('api_key');
            $this->apiKeyService->validateScope($apiKey, 'verify');

            $data = $request->getParsedBody();

            if (!is_array($data) || !isset($data['key'])) {
                return $this->jsonError($response, 'Missing key field', 'MISSING_FIELD', 400);
            }

            $domain = $data['domain'] ?? '';
            $countDev = $data['count_dev'] ?? true;

            $result = $this->licenseService->verify($data['key'], $domain, (bool) $countDev);

            return $this->jsonSuccess($response, $result);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($response, $e->getMessage(), 'VALIDATION_ERROR', 400);
        } catch (\Exception $e) {
            $this->logger->error('License verification failed', [
                'error'       => $e->getMessage(),
                'license_key' => isset($data['key']) ? substr($data['key'], 0, 8) . '...' : 'unknown',
                'domain'      => $data['domain'] ?? 'unknown',
            ]);

            return $this->jsonError($response, 'Internal server error', 'INTERNAL_ERROR', 500);
        }
    }

    public function activate(Request $request, Response $response): Response
    {
        try {
            // Check API key scope
            $apiKey = $request->getAttribute('api_key');
            $this->apiKeyService->validateScope($apiKey, 'activate');

            $data = $request->getParsedBody();

            if (!is_array($data) || !isset($data['key'], $data['domain'])) {
                return $this->jsonError($response, 'Missing key or domain field', 'MISSING_FIELD', 400);
            }

            $result = $this->licenseService->activateDomain($data['key'], $data['domain']);

            $statusCode = $result['activated'] ? 200 : 400;

            return $this->jsonSuccess($response, $result, $statusCode);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($response, $e->getMessage(), 'VALIDATION_ERROR', 400);
        } catch (\Exception $e) {
            $this->logger->error('Domain activation failed', [
                'error'       => $e->getMessage(),
                'license_key' => isset($data['key']) ? substr($data['key'], 0, 8) . '...' : 'unknown',
                'domain'      => $data['domain'] ?? 'unknown',
            ]);

            return $this->jsonError($response, 'Internal server error', 'INTERNAL_ERROR', 500);
        }
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        try {
            // Check API key scope
            $apiKey = $request->getAttribute('api_key');
            $this->apiKeyService->validateScope($apiKey, 'read');

            $licenseKey = $args['key'] ?? '';

            if (empty($licenseKey)) {
                return $this->jsonError($response, 'Missing license key', 'MISSING_PARAMETER', 400);
            }

            $license = $this->licenseService->getLicense($licenseKey);

            if (!$license) {
                return $this->jsonError($response, 'License not found', 'NOT_FOUND', 404);
            }

            return $this->jsonSuccess($response, $license);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($response, $e->getMessage(), 'VALIDATION_ERROR', 400);
        } catch (\Exception $e) {
            $this->logger->error('Get license failed', [
                'error'       => $e->getMessage(),
                'license_key' => isset($args['key']) ? substr($args['key'], 0, 8) . '...' : 'unknown',
            ]);

            return $this->jsonError($response, 'Internal server error', 'INTERNAL_ERROR', 500);
        }
    }

    private function jsonSuccess(Response $response, array $data, int $statusCode = 200): Response
    {
        $payload = json_encode($data);
        $response->getBody()->write($payload);

        return $response
            ->withStatus($statusCode)
            ->withHeader('Content-Type', 'application/json');
    }

    private function jsonError(Response $response, string $message, string $code, int $statusCode): Response
    {
        $payload = json_encode([
            'error'     => true,
            'message'   => $message,
            'code'      => $code,
            'timestamp' => date('c'),
        ]);

        $response->getBody()->write($payload);

        return $response
            ->withStatus($statusCode)
            ->withHeader('Content-Type', 'application/json');
    }
}
