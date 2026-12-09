<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::stale_jobs
 *
 * @group AutoConfig
 */
class StaleJobs extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$ids = array_column( $this->store->stale_jobs( $config['now'] ), 'id' );

		$this->assertSame( $expected['ids'], $ids );
		$this->assertSame( $expected['writes'], $this->writes );
	}
}
