<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\RUCSS\Abilities\Subscriber;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\Abilities\Context as AbilitiesContext;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\FastLane;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\Subscriber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\Subscriber::register_abilities and register_category
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_RegisterAbilities extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldRegisterOnlyWhenAbilitiesAreEnabled( $config, $expected ) {
		$context = Mockery::mock( AbilitiesContext::class );
		$context->shouldReceive( 'is_enabled' )->andReturn( $config['enabled'] );

		$fast_lane = Mockery::mock( FastLane::class );
		$fast_lane->shouldReceive( 'register' )->times( $expected['registered'] ? 1 : 0 );

		Functions\when( '__' )->returnArg();
		Functions\expect( 'wp_register_ability_category' )
			->times( $expected['registered'] ? 1 : 0 )
			->with( 'wp-rocket-rucss', Mockery::type( 'array' ) );

		$subscriber = new Subscriber( $fast_lane, $context );

		$this->assertSame(
			[
				'wp_abilities_api_init'            => 'register_abilities',
				'wp_abilities_api_categories_init' => 'register_category',
			],
			Subscriber::get_subscribed_events()
		);

		$subscriber->register_abilities();
		$subscriber->register_category();
	}
}
