<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Config;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Config::is_available
 * Test class covering \WP_Rocket\Engine\AutoConfig\Config::unavailable_reason
 *
 * @group AutoConfig
 */
class TestAvailability extends TestCase {
	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );
	}

	public function availabilityProvider() {
		return [
			'multisite not network-wide' => [ 'https://service.example.com', 'multisite', true, false, 'network-activated' ],
			'no https'                   => [ 'https://service.example.com', 'https', true, false, 'requires HTTPS' ],
			'app passwords disabled'     => [ 'https://service.example.com', 'disabled', true, false, 'disabled' ],
			'no mcp adapter'             => [ 'https://service.example.com', '', false, false, 'MCP Adapter' ],
			'no address'                 => [ null, '', true, false, '' ],
			'http address'               => [ 'http://service.example.com', '', true, false, '' ],
			'everything fine'            => [ 'https://service.example.com', '', true, true, '' ],
		];
	}

	/**
	 * @dataProvider availabilityProvider
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldReportAvailability( $url, $library_reason, $has_adapter, $expected_available, $expected_text ) {
		if ( null !== $url ) {
			$this->constants['WP_ROCKET_AUTOCONFIG_URL'] = $url;
		}

		$manager = Mockery::mock( 'alias:WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager' );
		$manager->shouldReceive( 'unavailable_reason' )->andReturn( $library_reason );

		if ( $has_adapter ) {
			eval( 'namespace WP\MCP\Core; class McpAdapter {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged
		}

		$config = new Config();

		$this->assertSame( $expected_available, $config->is_available() );

		if ( '' === $expected_text ) {
			return;
		}

		$this->assertStringContainsString( $expected_text, $config->unavailable_reason() );
	}
}
