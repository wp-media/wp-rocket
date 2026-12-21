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
 * Test class covering \WP_Rocket\Engine\AutoConfig\OptionList::get_prefill_options
 *
 * A scenario 'config' can hold 'recommendations' (what the data manager returns, false when none are cached),
 * 'tracked' (whether pages are tracked, true by default) and 'coming_soon' (what the
 * rocket_auto_config_coming_soon_options filter returns). A recommendation with 'hidden' is removed by the overrides.
 *
 * @group AutoConfig
 */
class Test_GetPrefillOptions extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$data_manager = Mockery::mock( DataManager::class );
		$overrides    = Mockery::mock( Overrides::class );

		$data_manager->shouldReceive( 'has_tracked_pages' )->andReturn( $config['tracked'] ?? true );
		$data_manager->shouldReceive( 'get_recommendations' )->andReturn( $config['recommendations'] );
		$overrides->shouldReceive( 'remove_hidden' )->andReturnUsing(
			function ( $recommendations ) {
				return array_values(
					array_filter(
						$recommendations,
						function ( $recommendation ) {
							return empty( $recommendation['hidden'] );
						}
					)
				);
			}
		);

		if ( array_key_exists( 'coming_soon', $config ) ) {
			Filters\expectApplied( 'rocket_auto_config_coming_soon_options' )->andReturn( $config['coming_soon'] );
		}

		$this->assertSame( $expected, ( new OptionList( $data_manager, $overrides ) )->get_prefill_options() );
	}
}
