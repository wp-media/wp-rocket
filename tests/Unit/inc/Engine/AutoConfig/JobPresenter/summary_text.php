<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobPresenter;

use WP_Rocket\Engine\AutoConfig\JobPresenter;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobPresenter::summary_text
 *
 * @group AutoConfig
 */
class SummaryText extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$text = JobPresenter::summary_text( $config['summary'] );

		foreach ( $expected['contains'] as $part ) {
			$this->assertStringContainsString( $part, $text );
		}
	}
}
