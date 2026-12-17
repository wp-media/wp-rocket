<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

use WP_Rocket\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::save_starting
 *
 * @group AutoConfig
 */
class SaveStarting extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		for ( $i = 1; $i <= $config['saves']; $i++ ) {
			$this->store->save_starting( $i, self::URL, 1000 + $i, $config['targets'] ?? [] );
			$this->saved[ JobStore::OPTION ][ count( $this->saved[ JobStore::OPTION ] ) - 1 ]['state'] = 'final';
		}

		$jobs = $this->store->all();

		$this->assertCount( $expected['count'], $jobs );

		foreach ( $expected['user_ids'] as $index => $user_id ) {
			$this->assertSame( $user_id, $jobs[ $index ]['user_id'] );
		}

		if ( isset( $expected['targets'] ) ) {
			$this->assertSame( $expected['targets'], $jobs[ count( $jobs ) - 1 ]['targets'] );
		}

		$this->assertSame( $expected['autoload'], $this->autoload );
	}
}
