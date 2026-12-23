<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\OptionList;

use Brain\Monkey\Filters;
use Mockery;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\DataManager;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Overrides\Overrides;
use WP_Rocket\Engine\AutoConfig\OptionList;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\OptionList::get_prefill_options, the rocket_auto_config_options filter
 *
 * A scenario 'config' holds 'plugin_list' (the slugs of the finished recommendations, empty for none), 'filtered'
 * (what the filter returns) and 'received' (the list the filter must get).
 *
 * @group AutoConfig
 */
class Test_GetPrefillOptionsFilter extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$data_manager = Mockery::mock( DataManager::class );
		$overrides    = Mockery::mock( Overrides::class );
		$slugs        = $config['plugin_list'];

		$data_manager->shouldReceive( 'has_tracked_pages' )->andReturn( true );
		$data_manager->shouldReceive( 'get_recommendations' )->andReturn(
			[
				'status'          => 'completed',
				'recommendations' => array_map(
					function ( $slug ) {
						return [ 'option_slug' => $slug ];
					},
					$slugs
				),
			]
		);
		$overrides->shouldReceive( 'remove_hidden' )->andReturnUsing(
			function ( $recommendations ) {
				return $recommendations;
			}
		);

		if ( array_key_exists( 'filtered', $config ) ) {
			Filters\expectApplied( 'rocket_auto_config_options' )
				->once()
				->with( $config['received'] )
				->andReturn( $config['filtered'] );
		}

		$this->assertSame( $expected, ( new OptionList( $data_manager, $overrides ) )->get_prefill_options() );
	}
}
