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
		$this->assertSame( $expected, JobPresenter::summary_text( $config['job'] ) );
	}
}
