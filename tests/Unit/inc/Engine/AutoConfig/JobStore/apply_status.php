<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

use WP_Rocket\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::apply_status
 *
 * @group AutoConfig
 */
class ApplyStatus extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		foreach ( $config['prime'] ?? [] as $update ) {
			$this->store->apply_status( $update['job_id'] ?? self::ID_1, $update['parsed'] ?? $this->status( $update['state'], $update['more'] ?? [] ) );
		}

		$this->writes = 0;
		$results      = [];

		foreach ( $config['updates'] as $update ) {
			$results[] = $this->store->apply_status( $update['job_id'] ?? self::ID_1, $update['parsed'] ?? $this->status( $update['state'], $update['more'] ?? [] ) );
		}

		$this->assertSame( $expected['results'], $results );

		if ( isset( $expected['job'] ) ) {
			$this->assertJob( self::ID_1, $expected['job'] );
		}

		if ( isset( $expected['writes'] ) ) {
			$this->assertSame( $expected['writes'], $this->writes );
		}

		if ( isset( $expected['settings_count'] ) ) {
			$this->assertCount( $expected['settings_count'], $this->store->get( self::ID_1 )['settings'] );
		}

		if ( isset( $expected['stored_keys'] ) ) {
			$stored = $this->saved[ JobStore::OPTION ][0];

			$this->assertSame( $expected['stored_keys'], array_keys( $stored ) );
			$this->assertSame( $expected['stored_summary_keys'], array_keys( $stored['summary'] ) );
		}

		foreach ( $expected['saved_excludes'] ?? [] as $text ) {
			$this->assertStringNotContainsString( $text, serialize( $this->saved ) );
		}
	}
}
