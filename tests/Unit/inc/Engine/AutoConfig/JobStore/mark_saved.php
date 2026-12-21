<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::mark_saved
 *
 * @group AutoConfig
 */
class Test_MarkSaved extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertSame( $expected['result'], $this->store->mark_saved( $config['id'] ?? self::ID_1 ) );
		$this->assertSame( $expected['writes'], $this->writes );
		$this->assertSame( $expected['saved'], $this->store->get( self::ID_1 )['saved'] ?? null );
	}
}
