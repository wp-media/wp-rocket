<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access\Issuer;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Access\Issuer::get_issuer_url
 *
 * @group AutoConfig
 */
class GetIssuerUrl extends TestCase {
	/**
	 * Gives the built-in address, the override when it is https on wp-rocket.me or a subdomain, and nothing otherwise.
	 *
	 * @dataProvider provideOverrides
	 *
	 * @param mixed  $override Value of the constant, null when undefined.
	 * @param string $expected Expected address.
	 */
	public function testShouldReturnExpected( $override, $expected ) {
		if ( null !== $override ) {
			$this->constants['WP_ROCKET_AI_CONFIG_ISSUER_URL'] = $override;
		}

		$this->assertSame( $expected, $this->issuer->get_issuer_url() );
	}

	/**
	 * Overrides.
	 *
	 * @return array
	 */
	public function provideOverrides() {
		$default = 'https://wp-rocket.me/wp-json/grnd/v1/configurator/token';

		return [
			'undefined'                => [ null, $default ],
			'empty'                    => [ '', $default ],
			'blank'                    => [ '   ', $default ],
			'not a string'             => [ true, $default ],
			'subdomain'                => [ 'https://staging.wp-rocket.me/x', 'https://staging.wp-rocket.me/x' ],
			'the domain itself'        => [ 'https://wp-rocket.me/other', 'https://wp-rocket.me/other' ],
			'trimmed'                  => [ '  https://staging.wp-rocket.me/x ', 'https://staging.wp-rocket.me/x' ],
			'uppercase host'           => [ 'https://STAGING.WP-ROCKET.ME/x', 'https://STAGING.WP-ROCKET.ME/x' ],
			'plain http'               => [ 'http://staging.wp-rocket.me/x', '' ],
			'another host'             => [ 'https://example.com/x', '' ],
			'a host ending the same'   => [ 'https://evilwp-rocket.me/x', '' ],
			'a host starting the same' => [ 'https://wp-rocket.me.example.com/x', '' ],
			'credentials in the url'   => [ 'https://user:pw@wp-rocket.me/x', '' ],
			'no scheme'                => [ 'staging.wp-rocket.me/x', '' ],
		];
	}
}
