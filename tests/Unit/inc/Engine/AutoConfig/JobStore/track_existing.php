<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::track_existing
 *
 * @group AutoConfig
 */
class TrackExisting extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertSame( $expected['result'], $this->store->track_existing( $config['id'], 5000 ) );

		$jobs = $this->store->all();

		if ( isset( $expected['count'] ) ) {
			$this->assertCount( $expected['count'], $jobs, 'The starting record is dropped, not duplicated.' );
		}

		foreach ( $expected['first'] as $field => $value ) {
			$this->assertSame( $value, $jobs[0][ $field ], $field );
		}
	}
}
