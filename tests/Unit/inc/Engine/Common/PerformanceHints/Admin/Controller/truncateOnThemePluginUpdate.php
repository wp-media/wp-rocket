<?php
declare(strict_types=1);

namespace WP_Rocket\tests\Unit\inc\Engine\Common\PerformanceHints\Admin\Controller;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\Common\Context\ContextInterface;
use WP_Rocket\Engine\Common\PerformanceHints\Admin\Controller;
use WP_Rocket\Engine\Media\AboveTheFold\Database\Queries\AboveTheFold;
use WP_Rocket\Engine\Media\AboveTheFold\Database\Tables\AboveTheFold as ATFTable;
use WP_Rocket\Engine\Media\AboveTheFold\Factory as ATFFactory;
use WP_Rocket\Tests\Unit\TestCase;
use WP_Theme;

/**
 * Test class covering WP_Rocket\Engine\Common\PerformanceHints\Admin\Controller::truncate_on_theme_plugin_update
 *
 * @group PerformanceHints
 */
class Test_TruncateOnThemePluginUpdate extends TestCase {
	private $controller;
	private $table;
	private $context;

	protected function setUp(): void {
		parent::setUp();

		$queries = $this->createMock( AboveTheFold::class );
		$queries->method( 'get_not_completed_count' )->willReturn( 0 );

		$this->table   = $this->createMock( ATFTable::class );
		$this->context = $this->createMock( ContextInterface::class );

		$atf_factory = $this->createMock( ATFFactory::class );
		$atf_factory->method( 'queries' )->willReturn( $queries );
		$atf_factory->method( 'table' )->willReturn( $this->table );
		$atf_factory->method( 'get_context' )->willReturn( $this->context );

		$this->controller = new Controller( [ $atf_factory ] );
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldDoExpected( $config, $expected ) {
		$theme = Mockery::mock( WP_Theme::class );
		$theme->shouldReceive( 'get_template' )->andReturn( $config['theme']['template'] );
		$theme->shouldReceive( 'get_stylesheet' )->andReturn( $config['theme']['stylesheet'] );

		Functions\expect( 'rocket_is_importing' )->once()->andReturn( $config['importing'] );
		Functions\when( 'wp_get_theme' )->justReturn( $theme );
		Functions\when( 'rocket_is_plugin_active' )->alias(
			function ( $plugin ) use ( $config ) {
				return in_array( $plugin, $config['active_plugins'], true );
			}
		);

		$consulted = [];

		Filters\expectApplied( 'rocket_performance_hints_clean_on_update' )
			->times( count( $expected['consulted'] ) )
			->andReturnUsing(
				function ( $truncate, $type, $item ) use ( $config, &$consulted ) {
					$consulted[] = [ $type, $item ];

					return in_array( $item, $config['opt_in'], true );
				}
			);

		// The feature context is only checked once an item was opted in.
		$opted_in = array_filter(
			$expected['consulted'],
			function ( $call ) use ( $config ) {
				return in_array( $call[1], $config['opt_in'], true );
			}
		);

		$this->context->expects( $opted_in ? $this->once() : $this->never() )
			->method( 'is_allowed' )
			->willReturn( $config['allowed'] );

		$this->table->expects( $expected['truncate'] ? $this->once() : $this->never() )
			->method( 'truncate' );

		$this->controller->truncate_on_theme_plugin_update( $config['hook_extra'] );

		$this->assertSame( $expected['consulted'], $consulted );
	}
}
