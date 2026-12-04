<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::set_running
 *
 * @group AutoConfig
 */
class SetRunning extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		foreach ( $config['prior'] ?? [] as $job_id ) {
			$this->store->set_running( $job_id );
		}

		$this->assertSame( $expected['result'], $this->store->set_running( $config['id'] ) );

		if ( isset( $expected['job'] ) ) {
			$this->assertJob( $config['id'], $expected['job'] );
		}
	}
}
