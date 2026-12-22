<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobPresenter;

use WP_Rocket\Engine\AutoConfig\JobPresenter;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobPresenter::present
 *
 * @group AutoConfig
 */
class Present extends TestCase {
	/**
	 * Only the fields a scenario 'expected' holds are asserted.
	 *
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$job = JobPresenter::present( $config['job'] );

		foreach ( [ 'started_label', 'state_label', 'summary_text', 'log_url', 'screen_state', 'screen_message', 'restore_message' ] as $field ) {
			if ( array_key_exists( $field, $expected ) ) {
				$this->assertSame( $expected[ $field ], $job[ $field ] );
			}
		}

		if ( array_key_exists( 'settings', $expected ) ) {
			$this->assertSame( $expected['settings'], $job['settings'] );
		}

		if ( array_key_exists( 'targets', $expected ) ) {
			$this->assertSame( $expected['targets'], $job['targets'] );
		}

		if ( isset( $expected['log_url_contains'] ) ) {
			$this->assertStringContainsString( $expected['log_url_contains'], $job['log_url'] );
		}
	}
}
