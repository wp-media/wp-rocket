<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Config;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Config::get_url
 * Test class covering \WP_Rocket\Engine\AutoConfig\Config::missing
 * Test class covering \WP_Rocket\Engine\AutoConfig\Config::allow_host
 * Test class covering \WP_Rocket\Engine\AutoConfig\Config::allow_port
 *
 * @group AutoConfig
 */
class TestConfiguration extends TestCase {
	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
	}

	public function urlProvider() {
		return [
			'unset'               => [ null, '', true ],
			'empty'               => [ '', '', true ],
			'not a string'        => [ 123, '', true ],
			'http address'        => [ 'http://service.example.com', '', true ],
			'no scheme'           => [ 'service.example.com', '', true ],
			'credentials in url'  => [ 'https://user:pass@service.example.com', '', true ],
			'valid https'         => [ 'https://service.example.com', 'https://service.example.com', false ],
			'valid with a port'   => [ 'https://service.example.com:8443', 'https://service.example.com:8443', false ],
			'trailing slash'      => [ 'https://service.example.com/', 'https://service.example.com', false ],
			'with a path'         => [ 'https://service.example.com/api/', 'https://service.example.com/api', false ],
			'query and fragment'  => [ 'https://service.example.com:8443/api?x=1#top', 'https://service.example.com:8443/api', false ],
		];
	}

	/**
	 * @dataProvider urlProvider
	 */
	public function testShouldValidateTheAddress( $value, $expected_url, $has_missing ) {
		if ( null !== $value ) {
			$this->constants['WP_ROCKET_AUTOCONFIG_URL'] = $value;
		}

		$config = new Config();

		$this->assertSame( $expected_url, $config->get_url() );
		$this->assertSame( $has_missing, [] !== $config->missing() );
	}

	public function testMissingShouldNameTheConstant() {
		$config = new Config();

		$missing = $config->missing();

		$this->assertCount( 1, $missing );
		$this->assertStringContainsString( 'WP_ROCKET_AUTOCONFIG_URL', $missing[0] );
	}

	public function testShouldAllowTheConfiguredHostOnly() {
		$this->constants['WP_ROCKET_AUTOCONFIG_URL'] = 'https://Service.Example.com:8443';

		$config = new Config();

		$this->assertTrue( $config->allow_host( false, 'service.example.com' ) );
		$this->assertFalse( $config->allow_host( false, 'other.example.com' ) );
		$this->assertTrue( $config->allow_host( true, 'other.example.com' ) );
	}

	public function testShouldAllowNoHostWhenTheAddressIsInvalid() {
		$this->constants['WP_ROCKET_AUTOCONFIG_URL'] = 'http://service.example.com';

		$config = new Config();

		$this->assertFalse( $config->allow_host( false, 'service.example.com' ) );
	}

	public function testShouldAddTheConfiguredPortOnce() {
		$this->constants['WP_ROCKET_AUTOCONFIG_URL'] = 'https://service.example.com:8443';

		$config = new Config();

		$this->assertSame( [ 80, 443, 8080, 8443 ], $config->allow_port( [ 80, 443, 8080 ] ) );
		$this->assertSame( [ 80, 443, 8080, 8443 ], $config->allow_port( [ 80, 443, 8080, 8443 ] ) );
	}

	public function testShouldNotAddAPortWhenTheAddressHasNone() {
		$this->constants['WP_ROCKET_AUTOCONFIG_URL'] = 'https://service.example.com';

		$config = new Config();

		$this->assertSame( [ 80, 443, 8080 ], $config->allow_port( [ 80, 443, 8080 ] ) );
	}
}
