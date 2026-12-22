<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\DashboardBlock;

use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\DashboardBlock::get_strings
 *
 * @group AutoConfig
 */
class GetStrings extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		Functions\when( '__' )->alias(
			function ( $text, $domain ) {
				return $domain . ':' . $text;
			}
		);

		$strings = $this->block->get_strings();

		$this->assertSame( $expected['keys'], array_keys( $strings ) );

		foreach ( $expected['texts'] as $key => $text ) {
			$this->assertSame( $text, $strings[ $key ] );
		}
	}
}
