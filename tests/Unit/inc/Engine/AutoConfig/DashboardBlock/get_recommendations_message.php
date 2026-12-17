<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\DashboardBlock;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\DashboardBlock::get_recommendations_message
 *
 * @group AutoConfig
 */
class GetRecommendationsMessage extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->givenConfig( $config );

		$message = $this->block->get_recommendations_message();

		if ( '' === $expected ) {
			$this->assertSame( '', $message );
		} else {
			$this->assertStringContainsString( $expected, $message );
		}
	}
}
