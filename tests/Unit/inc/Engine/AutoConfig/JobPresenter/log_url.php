<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobPresenter;

use WP_Rocket\Engine\AutoConfig\JobPresenter;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobPresenter::log_url
 *
 * @group AutoConfig
 */
class LogUrl extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, JobPresenter::log_url( $config['job_id'] ) );
	}
}
