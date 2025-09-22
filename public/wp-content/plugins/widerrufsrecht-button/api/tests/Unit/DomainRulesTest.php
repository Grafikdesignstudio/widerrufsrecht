<?php

declare(strict_types=1);

use Widerrufsrecht\Api\Domain\Licenses\DomainRules;

test(
	'normalizes host correctly',
	function () {
		$rules = new DomainRules( true, [] );

		expect( $rules->normalizeHost( 'https://example.com' ) )->toBe( 'example.com' );
		expect( $rules->normalizeHost( 'http://www.example.com' ) )->toBe( 'example.com' );
		expect( $rules->normalizeHost( 'www.example.com:8080' ) )->toBe( 'example.com' );
		expect( $rules->normalizeHost( 'Example.Com' ) )->toBe( 'example.com' );
	}
);

test(
	'identifies development domains correctly',
	function () {
		$devPatterns = [ 'localhost', '127.0.0.1', '.local', '.test', '.invalid', '.internal', '.staging.', '.dev' ];
		$rules       = new DomainRules( true, $devPatterns );

		expect( $rules->isDevDomain( 'localhost' ) )->toBeTrue();
		expect( $rules->isDevDomain( '127.0.0.1' ) )->toBeTrue();
		expect( $rules->isDevDomain( 'site.local' ) )->toBeTrue();
		expect( $rules->isDevDomain( 'app.test' ) )->toBeTrue();
		expect( $rules->isDevDomain( 'api.staging.example.com' ) )->toBeTrue();
		expect( $rules->isDevDomain( 'www.mysite.dev' ) )->toBeTrue();

		expect( $rules->isDevDomain( 'example.com' ) )->toBeFalse();
		expect( $rules->isDevDomain( 'production.example.com' ) )->toBeFalse();
	}
);

test(
	'validates domain format',
	function () {
		$rules = new DomainRules( true, [] );

		expect( $rules->isValidDomain( 'example.com' ) )->toBeTrue();
		expect( $rules->isValidDomain( 'sub.example.com' ) )->toBeTrue();
		expect( $rules->isValidDomain( '127.0.0.1' ) )->toBeTrue();
		expect( $rules->isValidDomain( 'localhost' ) )->toBeTrue();

		expect( $rules->isValidDomain( '' ) )->toBeFalse();
		expect( $rules->isValidDomain( 'invalid..domain' ) )->toBeFalse();
	}
);

test(
	'returns correct plan limits',
	function () {
		$rules = new DomainRules( true, [] );

		expect( $rules->getDomainLimit( 'single' ) )->toBe( 1 );
		expect( $rules->getDomainLimit( 'five' ) )->toBe( 5 );
		expect( $rules->getDomainLimit( 'unlimited' ) )->toBe( -1 );
		expect( $rules->getDomainLimit( 'developer' ) )->toBe( -1 );
		expect( $rules->getDomainLimit( 'unknown' ) )->toBe( 0 );
	}
);

test(
	'checks domain activation limits',
	function () {
		$rules = new DomainRules( true, [] );

		expect( $rules->canActivateDomain( 'single', 0 ) )->toBeTrue();
		expect( $rules->canActivateDomain( 'single', 1 ) )->toBeFalse();

		expect( $rules->canActivateDomain( 'five', 4 ) )->toBeTrue();
		expect( $rules->canActivateDomain( 'five', 5 ) )->toBeFalse();

		expect( $rules->canActivateDomain( 'unlimited', 999 ) )->toBeTrue();
		expect( $rules->canActivateDomain( 'developer', 999 ) )->toBeTrue();
	}
);
