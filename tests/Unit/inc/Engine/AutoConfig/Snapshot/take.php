<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Snapshot;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Snapshot::take
 *
 * @group AutoConfig
 */
class Take extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertSame( $expected['result'], $this->snapshot->take( $config['ref'], $config['now'] ) );
		$this->assertSame( $expected['stored'], $this->db[ self::OPTION ] ?? null );

		if ( isset( $expected['autoload'] ) ) {
			$this->assertSame( $expected['autoload'], $this->autoload[ self::OPTION ] );
		}

		if ( isset( $expected['calls'] ) ) {
			$this->assertSame( $expected['calls'], $this->calls );
		}
	}
}
