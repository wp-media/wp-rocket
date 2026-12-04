<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\LogScrubber;

use WP_Rocket\Engine\AutoConfig\LogScrubber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\LogScrubber::scrub
 *
 * @covers \WP_Rocket\Engine\AutoConfig\LogScrubber::scrub
 * @covers \WP_Rocket\Engine\AutoConfig\LogScrubber::unique_name
 *
 * @group AutoConfig
 */
class Scrub extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$scrubbed = LogScrubber::scrub( $config['input'], $config['key'] );

		$this->assertSame( $expected, $scrubbed );

		if ( is_array( $expected ) && strlen( $config['key'] ) >= 6 ) {
			$this->assertStringNotContainsString( $config['key'], json_encode( $scrubbed, JSON_UNESCAPED_SLASHES ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
		}
	}
}
