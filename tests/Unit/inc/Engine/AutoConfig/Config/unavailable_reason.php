<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Config;

use Mockery;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Config::unavailable_reason
 *
 * @group AutoConfig
 */
class UnavailableReason extends TestCase {
	/**
	 * @dataProvider configTestData
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$manager = Mockery::mock( 'alias:WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager' );
		$manager->shouldReceive( 'unavailable_reason' )->andReturn( $config['library_reason'] );

		if ( $config['has_adapter'] ) {
			eval( 'namespace WP\MCP\Core; class McpAdapter {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged
		}

		$this->assertStringContainsString( $expected, $this->makeConfig( $config )->unavailable_reason() );
	}
}
