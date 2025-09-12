<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Http\Controllers;

use Doctrine\DBAL\Connection;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Log\LoggerInterface;
use Widerrufsrecht\Api\Domain\Webhooks\WebhookVerifier;
use Widerrufsrecht\Api\Support\Clock;

class WebhookController
{
    public function __construct(
        private WebhookVerifier $webhookVerifier,
        private Connection $db,
        private LoggerInterface $logger
    ) {
    }

    public function handle(Request $request, Response $response): Response
    {
        try {
            // Get signature from header
            $signature = $request->getHeaderLine('X-Widerruf-Signature');
            $payload = (string) $request->getBody();

            // Verify webhook signature
            if (!$this->webhookVerifier->verify($payload, $signature)) {
                $this->logger->warning('Invalid webhook signature', [
                    'signature' => $signature,
                    'ip'        => $this->getClientIp($request),
                ]);

                return $this->jsonError($response, 'Invalid signature', 'INVALID_SIGNATURE', 401);
            }

            // Parse payload
            $data = json_decode($payload, true);
            if (null === $data) {
                return $this->jsonError($response, 'Invalid JSON payload', 'INVALID_PAYLOAD', 400);
            }

            $event = $data['event'] ?? '';
            $eventData = $data['data'] ?? [];

            if (empty($event)) {
                return $this->jsonError($response, 'Missing event field', 'MISSING_FIELD', 400);
            }

            // Validate event data
            if (!$this->webhookVerifier->validateEventData($event, $eventData)) {
                return $this->jsonError($response, 'Invalid event data', 'INVALID_EVENT_DATA', 400);
            }

            // Store webhook for processing
            $this->storeWebhook($event, $eventData, $signature);

            // Process webhook immediately (could be queued for better performance)
            $this->processWebhook($event, $eventData);

            $this->logger->info('Webhook processed successfully', [
                'event'       => $event,
                'license_key' => isset($eventData['license_key']) ? substr($eventData['license_key'], 0, 8) . '...' : null,
            ]);

            return $this->jsonSuccess($response, [
                'status'    => 'received',
                'event'     => $event,
                'timestamp' => date('c'),
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Webhook processing failed', [
                'error' => $e->getMessage(),
                'event' => $event ?? 'unknown',
            ]);

            return $this->jsonError($response, 'Internal server error', 'INTERNAL_ERROR', 500);
        }
    }

    private function storeWebhook(string $event, array $data, string $signature): void
    {
        try {
            $this->db->insert('webhooks', [
                'event'      => $event,
                'payload'    => json_encode($data),
                'signature'  => $signature,
                'created_at' => Clock::now()->format('Y-m-d H:i:s'),
            ]);
        } catch (\Exception $e) {
            $this->logger->warning('Failed to store webhook', [
                'event' => $event,
                'error' => $e->getMessage(),
            ]);
            // Don't fail the webhook processing if storage fails
        }
    }

    private function processWebhook(string $event, array $data): void
    {
        switch ($event) {
            case 'license.updated':
                $this->handleLicenseUpdated($data);
                break;

            case 'license.revoked':
                $this->handleLicenseRevoked($data);
                break;

            case 'license.created':
                $this->handleLicenseCreated($data);
                break;

            case 'domain.activated':
                $this->handleDomainActivated($data);
                break;

            default:
                $this->logger->info('Unknown webhook event', ['event' => $event]);
        }
    }

    private function handleLicenseUpdated(array $data): void
    {
        $licenseKey = $data['license_key'];
        $updates = [];

        if (isset($data['status'])) {
            $updates['status'] = $data['status'];
        }

        if (isset($data['expires_at'])) {
            $updates['expires_at'] = $data['expires_at'];
        }

        if (isset($data['auto_renew'])) {
            $updates['auto_renew'] = $data['auto_renew'] ? 1 : 0;
        }

        if (!empty($updates)) {
            $updates['updated_at'] = Clock::now()->format('Y-m-d H:i:s');

            try {
                $this->db->update('licenses', $updates, ['key' => $licenseKey]);

                $this->logger->info('License updated via webhook', [
                    'license_key' => substr($licenseKey, 0, 8) . '...',
                    'updates'     => array_keys($updates),
                ]);
            } catch (\Exception $e) {
                $this->logger->error('Failed to update license via webhook', [
                    'license_key' => substr($licenseKey, 0, 8) . '...',
                    'error'       => $e->getMessage(),
                ]);
            }
        }
    }

    private function handleLicenseRevoked(array $data): void
    {
        $licenseKey = $data['license_key'];
        $reason = $data['reason'] ?? 'webhook';

        try {
            $this->db->update('licenses', [
                'status'     => 'revoked',
                'updated_at' => Clock::now()->format('Y-m-d H:i:s'),
            ], ['key' => $licenseKey]);

            $this->logger->info('License revoked via webhook', [
                'license_key' => substr($licenseKey, 0, 8) . '...',
                'reason'      => $reason,
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Failed to revoke license via webhook', [
                'license_key' => substr($licenseKey, 0, 8) . '...',
                'error'       => $e->getMessage(),
            ]);
        }
    }

    private function handleLicenseCreated(array $data): void
    {
        // This might be used for notifications or analytics
        $this->logger->info('License created notification received via webhook', [
            'license_key' => substr($data['license_key'], 0, 8) . '...',
            'plan'        => $data['plan'] ?? 'unknown',
        ]);
    }

    private function handleDomainActivated(array $data): void
    {
        // This might be used for notifications or analytics
        $this->logger->info('Domain activated notification received via webhook', [
            'license_key' => substr($data['license_key'], 0, 8) . '...',
            'domain'      => $data['domain'] ?? 'unknown',
        ]);
    }

    private function getClientIp(Request $request): string
    {
        $serverParams = $request->getServerParams();

        return $serverParams['HTTP_X_FORWARDED_FOR'] ??
               $serverParams['HTTP_X_REAL_IP'] ??
               $serverParams['REMOTE_ADDR'] ??
               'unknown';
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
