<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\InputParser;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\InputParser;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\InputParser.
 *
 * A scenario 'expected' only asserts the keys it holds, see assertParsed().
 */
abstract class TestCase extends UnitTestCase {
	protected $parser;

	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
		Functions\when( 'wp_parse_url' )->alias( 'parse_url' );

		$this->parser = new InputParser();
	}

	/**
	 * Asserts what a scenario 'expected' holds about a parsed result.
	 *
	 * @param array $result   Result of the parser.
	 * @param array $expected Keys: values, count (number of values), error (exact message), error_contains, refused (any error).
	 */
	protected function assertParsed( array $result, array $expected ): void {
		if ( array_key_exists( 'values', $expected ) ) {
			$this->assertSame( $expected['values'], $result['values'] );
		}

		if ( isset( $expected['count'] ) ) {
			$this->assertCount( $expected['count'], $result['values'] );
		}

		if ( array_key_exists( 'error', $expected ) ) {
			$this->assertSame( $expected['error'], $result['error'] );
		}

		if ( isset( $expected['error_contains'] ) ) {
			$this->assertStringContainsString( $expected['error_contains'], $result['error'] );
		}

		if ( ! empty( $expected['refused'] ) ) {
			$this->assertNotSame( '', $result['error'] );
		}
	}
}
