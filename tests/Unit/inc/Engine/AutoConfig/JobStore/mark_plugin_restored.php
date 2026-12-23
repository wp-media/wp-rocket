<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::mark_plugin_restored
 *
 * @group AutoConfig
 */
class MarkPluginRestored extends StateTestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config );

		$this->assertSame( $expected['result'], $this->store->mark_plugin_restored( $config['ref'], $config['exact'] ) );
		$this->assertSame( $expected['plugin_restored'], array_column( $this->store->all(), 'plugin_restored', 'id' ) );
	}
}
