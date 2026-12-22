<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobPresenter;

use WP_Rocket\Engine\AutoConfig\JobPresenter;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobPresenter::log_url_text
 *
 * The address of the dashboard (log_url() and present()['log_url']) must keep opening the JSON log: it never carries the format.
 *
 * @group AutoConfig
 */
class LogUrlText extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, JobPresenter::log_url_text( $config['job_id'] ) );
	}

	public function testTheDashboardAddressShouldNeverCarryTheFormat() {
		$id = 'CONFIG--01HZX0000000000000000000AA';

		$this->assertStringNotContainsString( 'format', JobPresenter::log_url( $id ) );
		$this->assertStringNotContainsString( 'format', JobPresenter::present( [ 'id' => $id ] )['log_url'] );
		$this->assertSame(
			'https://site.example.com/wp-json/wp-rocket/v1/auto-config/jobs/CONFIG--01HZX0000000000000000000AA/log?_wpnonce=abc123',
			JobPresenter::present( [ 'id' => $id ] )['log_url']
		);
	}
}
