<?php

declare(strict_types=1);

namespace Widerrufsrecht\Api\Domain\Webhooks;

class WebhookVerifier
{
    public function __construct(
        private string $sharedSecret
    ) {
    }

    public function sign(string $payload): string
    {
        return 'sha256=' . hash_hmac('sha256', $payload, $this->sharedSecret);
    }

    public function verify(string $payload, string $signature): bool
    {
        if (empty($signature)) {
            return false;
        }

        $expectedSignature = $this->sign($payload);

        // Use hash_equals for constant-time comparison to prevent timing attacks
        return hash_equals($expectedSignature, $signature);
    }

    public function createWebhookPayload(string $event, array $data = []): array
    {
        return [
            'event'     => $event,
            'timestamp' => date('c'),
            'data'      => $data,
        ];
    }

    public function sendWebhook(string $url, string $event, array $data = [], array $headers = []): bool
    {
        $payload = $this->createWebhookPayload($event, $data);
        $jsonPayload = json_encode($payload);

        if (false === $jsonPayload) {
            return false;
        }

        $signature = $this->sign($jsonPayload);

        $defaultHeaders = [
            'Content-Type: application/json',
            'X-Widerruf-Signature: ' . $signature,
            'User-Agent: Widerruf-Licensing-API/1.0',
        ];

        $allHeaders = array_merge($defaultHeaders, $headers);

        $context = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => implode("\r\n", $allHeaders),
                'content'       => $jsonPayload,
                'timeout'       => 30,
                'ignore_errors' => true,
            ],
        ]);

        $result = @file_get_contents($url, false, $context);

        // Check if request was successful (2xx status code)
        if (isset($http_response_header)) {
            $statusLine = $http_response_header[0] ?? '';
            preg_match('/HTTP\/\d\.\d\s+(\d+)/', $statusLine, $matches);
            $statusCode = isset($matches[1]) ? (int) $matches[1] : 0;

            return $statusCode >= 200 && $statusCode < 300;
        }

        return false !== $result;
    }

    public function validateEventData(string $event, array $data): bool
    {
        switch ($event) {
            case 'license.created':
                return isset($data['license_key'], $data['plan'], $data['customer_email']);

            case 'license.updated':
                return isset($data['license_key']);

            case 'license.revoked':
                return isset($data['license_key'], $data['reason']);

            case 'domain.activated':
                return isset($data['license_key'], $data['domain']);

            default:
                return false;
        }
    }

    public function extractSignatureFromHeader(string $header): string
    {
        if (0 === strpos($header, 'sha256=')) {
            return $header;
        }

        return '';
    }
}
