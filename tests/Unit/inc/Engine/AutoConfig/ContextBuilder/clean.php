<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\ContextBuilder;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\ContextBuilder::clean
 *
 * A scenario 'config' holds the 'text' to clean. Its 'expected' holds the cleaned 'text'. Every text returned is also
 * checked against the rules of the service (ServiceRules).
 *
 * @covers \WP_Rocket\Engine\AutoConfig\ContextBuilder::clean
 *
 * @group AutoConfig
 */
class Clean extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$cleaned = $this->builder->clean( $config['text'] );

		$this->assertSame( $expected['text'], $cleaned );

		if ( '' !== $cleaned ) {
			$this->assertNull( ServiceRules::field_problem( $cleaned ), $cleaned );
		}

		if ( isset( $expected['max_js_length'] ) ) {
			$this->assertLessThanOrEqual( $expected['max_js_length'], ServiceRules::js_length( $cleaned ) );
		}
	}
}
