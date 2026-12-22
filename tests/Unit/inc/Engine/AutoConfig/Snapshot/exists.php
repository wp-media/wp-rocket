<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Snapshot;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Snapshot::exists
 *
 * @group AutoConfig
 */
class Exists extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertSame( $expected['result'], $this->snapshot->exists() );
		$this->assertSame( $expected['stored'], $this->db[ self::OPTION ] ?? null, 'The row is only read.' );
		$this->assertSame( $expected['calls'], $this->calls );
	}
}
