<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Support\Subscriber;

use Mockery;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\License\API\User;
use WP_Rocket\Engine\Support\Meta;
use WP_Rocket\Engine\Support\Rest;
use WP_Rocket\Engine\Support\Subscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Support\Subscriber::filter_allowed_issuer_hosts
 *
 * @group Support
 */
class TestFilterAllowedIssuerHosts extends TestCase {
	/**
	 * @dataProvider providerData
	 */
	public function testShouldReturnExpectedHosts( $hosts, $product, $constant, $expected ) {
		$this->constants['WP_ROCKET_WAP_ISSUER_URL'] = $constant;

		$subscriber = new Subscriber( Mockery::mock( Rest::class ), Mockery::mock( Meta::class ), Mockery::mock( Options_Data::class ), Mockery::mock( User::class ) );

		$this->assertSame( $expected, $subscriber->filter_allowed_issuer_hosts( $hosts, $product ) );
	}

	/**
	 * Data provider: incoming hosts, product, issuer constant value and the expected hosts.
	 *
	 * @return array
	 */
	public function providerData(): array {
		return [
			'otherProductIsUntouched' => [ [ 'other.com' ], 'other', 'https://staging.wp-rocket.me/x', [ 'other.com' ] ],
			'emptyProductIsUntouched' => [ [ 'other.com' ], '', false, [ 'other.com' ] ],
			'otherProductNonArray'    => [ 'foo', 'other', false, 'foo' ],
			'default'                 => [ [], 'wprocket', false, [ 'wp-rocket.me' ] ],
			'incomingHostsReplaced'   => [ [ 'other.com' ], 'wprocket', false, [ 'wp-rocket.me' ] ],
			'nonArrayHosts'           => [ 'foo', 'wprocket', false, [ 'wp-rocket.me' ] ],
			'stagingConstant'         => [ [], 'wprocket', 'https://staging.wp-rocket.me/wp-json/grnd/v1/token', [ 'wp-rocket.me', 'staging.wp-rocket.me' ] ],
			'constantSameAsDefault'   => [ [], 'wprocket', 'https://wp-rocket.me/wp-json/grnd/v1/token', [ 'wp-rocket.me' ] ],
			'uppercaseHost'           => [ [], 'wprocket', 'https://STAGING.WP-Rocket.me/token', [ 'wp-rocket.me', 'staging.wp-rocket.me' ] ],
			'untrimmedConstant'       => [ [], 'wprocket', "  https://staging.wp-rocket.me/token \n", [ 'wp-rocket.me', 'staging.wp-rocket.me' ] ],
			// The constant is trusted wp-config input: the real host of this URL is evil.com, so it is allowed on purpose.
			'userinfoUrl'             => [ [], 'wprocket', 'https://wp-rocket.me@evil.com/', [ 'wp-rocket.me', 'evil.com' ] ],
			'arrayConstant'           => [ [], 'wprocket', [ 'https://evil.com' ], [ 'wp-rocket.me' ] ],
			'intConstant'             => [ [], 'wprocket', 123, [ 'wp-rocket.me' ] ],
			'emptyConstant'           => [ [], 'wprocket', '', [ 'wp-rocket.me' ] ],
			'whitespaceConstant'      => [ [], 'wprocket', '   ', [ 'wp-rocket.me' ] ],
			'unparseableConstant'     => [ [], 'wprocket', 'http:///', [ 'wp-rocket.me' ] ],
			'hostlessConstant'        => [ [], 'wprocket', 'not a url', [ 'wp-rocket.me' ] ],
		];
	}
}
