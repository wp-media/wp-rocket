<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Actions;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Actions::start
 *
 * @group AutoConfig
 */
class Start extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->arrange( $config['mocks'] );

		if ( isset( $config['context'] ) ) {
			$this->context_builder->shouldReceive( 'build' )->once()->with( 7 )->andReturn( $config['context'] );
		}

		if ( ! empty( $config['context_throws'] ) ) {
			$this->context_builder->shouldReceive( 'build' )->once()->andThrow( new \RuntimeException( 'boom' ) );
		}

		if ( isset( $expected['exception'] ) ) {
			$this->expectException( $expected['exception'] );
			$this->actions->start( 7, 'admin', '', '' );

			return;
		}

		$response = $this->actions->start( 7, 'admin', $config['options_text'] ?? '', $config['pages_text'] ?? '' );

		$start_contexts = $expected['start_contexts'] ?? null;

		unset( $expected['start_contexts'] );

		$this->assertResponse( $response, $expected );

		if ( null !== $start_contexts ) {
			$this->assertSame( $start_contexts, array_map(
					static function ( array $args ) {
						return $args[4] ?? [];
					},
					$this->recorded
				) );
		}
	}
}
