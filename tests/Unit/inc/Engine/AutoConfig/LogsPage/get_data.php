<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\LogsPage;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\LogsPage::get_data
 *
 * A scenario 'config' holds the 'jobs' of the store, in the order the store keeps them; a job is an 'id' and a 'started'
 * time, and 'count' builds that many jobs one hour apart instead. Its 'expected' holds the 'ids' in the order of the page,
 * and optionally the 'labels' and 'log_urls' of the rows.
 *
 * @covers \WP_Rocket\Engine\AutoConfig\LogsPage
 * @uses   \WP_Rocket\Engine\AutoConfig\JobPresenter
 * @uses   \WP_Rocket\Engine\AutoConfig\JobStore::is_valid_id
 * @uses   \WP_Rocket\Abstract_Render
 *
 * @group AutoConfig
 */
class GetData extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$jobs = $config['jobs'] ?? [];

		for ( $i = 0; $i < ( $config['count'] ?? 0 ); $i++ ) {
			$jobs[] = [
				'id'      => 'CONFIG--01HZX' . sprintf( '%021d', $i ),
				'started' => 1000000 + $i * 3600,
			];
		}

		$this->store->shouldReceive( 'all' )->andReturn( $jobs );

		$rows = $this->page->get_data()['jobs'];

		if ( isset( $expected['ids'] ) ) {
			$this->assertSame( $expected['ids'], array_column( $rows, 'id' ) );
		}

		if ( isset( $expected['labels'] ) ) {
			$this->assertSame( $expected['labels'], array_column( $rows, 'started_label' ) );
		}

		if ( isset( $expected['log_urls'] ) ) {
			$this->assertSame( $expected['log_urls'], array_column( $rows, 'log_url' ) );
		}

		if ( isset( $expected['first_ids'] ) ) {
			$this->assertSame( $expected['first_ids'], array_slice( array_column( $rows, 'id' ), 0, count( $expected['first_ids'] ) ) );
		}

		if ( isset( $expected['count'] ) ) {
			$this->assertCount( $expected['count'], $rows );
		}
	}
}
