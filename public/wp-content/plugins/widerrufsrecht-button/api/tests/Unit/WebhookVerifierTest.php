<?php

declare(strict_types=1);

use Widerrufsrecht\Api\Domain\Webhooks\WebhookVerifier;

test(
	'creates and verifies webhook signature correctly',
	function () {
		$secret   = 'test-secret';
		$verifier = new WebhookVerifier( $secret );
		$payload  = '{"event":"test","data":{}}';

		$signature = $verifier->sign( $payload );

		expect( $signature )->toStartWith( 'sha256=' );
		expect( $verifier->verify( $payload, $signature ) )->toBeTrue();
	}
);

test(
	'rejects invalid webhook signatures',
	function () {
		$secret   = 'test-secret';
		$verifier = new WebhookVerifier( $secret );
		$payload  = '{"event":"test","data":{}}';

		expect( $verifier->verify( $payload, 'invalid-signature' ) )->toBeFalse();
		expect( $verifier->verify( $payload, 'sha256=wrong-hash' ) )->toBeFalse();
		expect( $verifier->verify( $payload, '' ) )->toBeFalse();
	}
);

test(
	'creates webhook payload with correct structure',
	function () {
		$verifier = new WebhookVerifier( 'secret' );
		$payload  = $verifier->createWebhookPayload( 'test.event', [ 'key' => 'value' ] );

		expect( $payload )->toHaveKeys( [ 'event', 'timestamp', 'data' ] );
		expect( $payload['event'] )->toBe( 'test.event' );
		expect( $payload['data'] )->toBe( [ 'key' => 'value' ] );
		expect( $payload['timestamp'] )->toMatch( '/\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+\d{2}:\d{2}/' );
	}
);

test(
	'validates event data correctly',
	function () {
		$verifier = new WebhookVerifier( 'secret' );

		expect(
			$verifier->validateEventData(
				'license.created',
				[
					'license_key'    => 'ABCD-1234-EFGH-5678',
					'plan'           => 'single',
					'customer_email' => 'test@example.com',
				]
			)
		)->toBeTrue();

		expect(
			$verifier->validateEventData(
				'license.updated',
				[
					'license_key' => 'ABCD-1234-EFGH-5678',
				]
			)
		)->toBeTrue();

		expect(
			$verifier->validateEventData(
				'license.revoked',
				[
					'license_key' => 'ABCD-1234-EFGH-5678',
					'reason'      => 'refund',
				]
			)
		)->toBeTrue();

		expect(
			$verifier->validateEventData(
				'domain.activated',
				[
					'license_key' => 'ABCD-1234-EFGH-5678',
					'domain'      => 'example.com',
				]
			)
		)->toBeTrue();

		// Invalid data
		expect( $verifier->validateEventData( 'license.created', [] ) )->toBeFalse();
		expect( $verifier->validateEventData( 'unknown.event', [] ) )->toBeFalse();
	}
);

test(
	'extracts signature from header',
	function () {
		$verifier = new WebhookVerifier( 'secret' );

		expect( $verifier->extractSignatureFromHeader( 'sha256=abc123' ) )->toBe( 'sha256=abc123' );
		expect( $verifier->extractSignatureFromHeader( 'invalid' ) )->toBe( '' );
	}
);
