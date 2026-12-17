<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\ContextBuilder;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\ContextBuilder;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\ContextBuilder.
 */
abstract class TestCase extends UnitTestCase {
	/**
	 * Builder whose sources (roles, versions, theme, plugins, hosting) are the ones a test sets.
	 *
	 * @var ContextBuilder|\Mockery\MockInterface
	 */
	protected $builder;

	public function set_up() {
		parent::set_up();

		Functions\when( 'wp_json_encode' )->alias(
			function ( $data, $flags = 0 ) {
				return json_encode( $data, $flags ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
			}
		);

		$this->builder = new ContextBuilder();
	}

	/**
	 * Builds a builder whose sources give the values of a scenario.
	 *
	 * @param array $sources Keys: roles, versions, theme, plugins, hosting. A key left out gives an empty value.
	 *
	 * @return ContextBuilder
	 */
	protected function builder_with( array $sources ): ContextBuilder {
		$builder = Mockery::mock( ContextBuilder::class )->makePartial()->shouldAllowMockingProtectedMethods();

		$builder->shouldReceive( 'get_roles' )->andReturn( $sources['roles'] ?? [] );
		$builder->shouldReceive( 'get_raw_versions' )->andReturn( $sources['versions'] ?? [] );
		$builder->shouldReceive( 'get_theme' )->andReturn(
			$sources['theme'] ?? [
				'name'    => '',
				'version' => '',
			]
		);
		$builder->shouldReceive( 'get_raw_plugins' )->andReturn( $sources['plugins'] ?? [] );
		$builder->shouldReceive( 'get_hosting' )->andReturn( $sources['hosting'] ?? '' );

		return $builder;
	}
}
