<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Snapshot;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Snapshot::record_failure
 *
 * @group AutoConfig
 */
class RecordFailure extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertSame( $expected['result'], $this->snapshot->record_failure( $config['now'] ?? 1000 ) );
		$this->assertSame( $expected['stored'], $this->db[ self::OPTION ] ?? null );
		$this->assertNotContains( 'add:' . self::OPTION, $this->calls );
	}
}
