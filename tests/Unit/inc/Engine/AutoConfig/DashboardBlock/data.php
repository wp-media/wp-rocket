<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\DashboardBlock;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\DataManager;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Overrides\Overrides;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Engine\AutoConfig\DashboardBlock;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\DashboardBlock
 *
 * @group AutoConfig
 */
class TestData extends TestCase {
	const JOB_ID = 'CONFIG--01HZX0000000000000000000AA';

	private $service_config;
	private $store;
	private $credentials;
	private $data_manager;
	private $overrides;
	private $block;

	public function set_up() {
		parent::set_up();

		if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
			define( 'HOUR_IN_SECONDS', 3600 );
		}

		Functions\when( '__' )->returnArg();
		Functions\when( 'get_current_user_id' )->justReturn( 7 );
		Functions\when( 'admin_url' )->returnArg();
		Functions\when( 'wp_create_nonce' )->justReturn( 'nonce' );
		Functions\when( 'add_query_arg' )->alias(
			function ( $args, $url ) {
				return $url . '?' . http_build_query( $args );
			}
		);
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'wp_date' )->alias(
			function ( $format, $timestamp ) {
				return gmdate( $format, $timestamp );
			}
		);

		$this->service_config       = Mockery::mock( Config::class );
		$this->store        = Mockery::mock( JobStore::class );
		$this->credentials  = Mockery::mock( Credentials::class );
		$this->data_manager = Mockery::mock( DataManager::class );
		$this->overrides    = Mockery::mock( Overrides::class );
		$this->block        = new DashboardBlock( '/templates', $this->service_config, $this->store, $this->credentials, $this->data_manager, $this->overrides );

		$this->overrides->shouldReceive( 'remove_hidden' )->andReturnUsing(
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
		)->byDefault();
		$this->store->shouldReceive( 'all' )->andReturn( [] )->byDefault();
		$this->store->shouldReceive( 'active' )->andReturn( null )->byDefault();
		$this->credentials->shouldReceive( 'has_consent' )->with( 7 )->andReturn( false )->byDefault();
		$this->data_manager->shouldReceive( 'has_tracked_pages' )->andReturn( true )->byDefault();
		$this->data_manager->shouldReceive( 'get_status' )->andReturn( 'completed' )->byDefault();
		$this->data_manager->shouldReceive( 'get_recommendations' )->andReturn( false )->byDefault();
	}

	public function testPrefillShouldKeepTheVisibleRecommendationsWithoutTheRefusedOnes() {
		$this->data_manager->shouldReceive( 'get_recommendations' )->andReturn(
			[
				'status'          => 'completed',
				'recommendations' => [
					[ 'option_slug' => 'minify_css' ],
					[ 'option_slug' => 'optimize_css_delivery' ],
					[ 'option_slug' => 'plugin_rocketcdn', 'hidden' => true ],
					[ 'option_slug' => 'delay_js' ],
					[ 'option_slug' => 'delay_js_execution_safe_mode' ],
					[ 'option_slug' => 'minify_concatenate_js' ],
					[ 'option_slug' => 'minify_css' ],
					[ 'title' => 'no slug' ],
				],
			]
		);

		$this->assertSame( [ 'minify_css', 'delay_js' ], $this->block->get_prefill_options() );
	}

	public function testPrefillShouldBeEmptyWithoutCachedRecommendations() {
		$this->assertSame( [], $this->block->get_prefill_options() );
	}

	public function stateProvider() {
		return [
			'no pages'       => [ false, 'completed', 'no page is tracked' ],
			'other language' => [ true, 'expired', 'language' ],
			'failed'         => [ true, 'failed', 'failed to load' ],
			'loading'        => [ true, 'loading', 'still loading' ],
			'pending'        => [ true, 'pending', 'still loading' ],
			'ready'          => [ true, 'completed', '' ],
		];
	}

	/**
	 * @dataProvider stateProvider
	 */
	public function testShouldDescribeTheStateOfTheRecommendations( $tracked, $status, $expected ) {
		$this->data_manager->shouldReceive( 'has_tracked_pages' )->andReturn( $tracked );
		$this->data_manager->shouldReceive( 'get_status' )->andReturn( $status );

		$message = $this->block->get_recommendations_message();

		if ( '' === $expected ) {
			$this->assertSame( '', $message );
		} else {
			$this->assertStringContainsString( $expected, $message );
		}
	}

	public function testUnavailableShouldListWhatIsMissing() {
		$this->service_config->shouldReceive( 'is_available' )->andReturn( false );
		$this->service_config->shouldReceive( 'missing' )->andReturn( [ 'The constant is not defined.' ] );

		$data = $this->block->get_data();

		$this->assertFalse( $data['available'] );
		$this->assertSame( [ 'The constant is not defined.' ], $data['unavailable'] );
	}

	public function testUnavailableShouldGiveTheReasonWhenNothingIsMissing() {
		$this->service_config->shouldReceive( 'is_available' )->andReturn( false );
		$this->service_config->shouldReceive( 'missing' )->andReturn( [] );
		$this->service_config->shouldReceive( 'unavailable_reason' )->andReturn( 'Needs HTTPS.' );

		$this->assertSame( [ 'Needs HTTPS.' ], $this->block->get_data()['unavailable'] );
	}

	public function testAvailableShouldGiveThePrefillConsentAndJobs() {
		$this->service_config->shouldReceive( 'is_available' )->andReturn( true );
		$this->credentials->shouldReceive( 'has_consent' )->with( 7 )->andReturn( true );
		$this->data_manager->shouldReceive( 'get_recommendations' )->andReturn(
			[
				'status'          => 'completed',
				'recommendations' => [ [ 'option_slug' => 'minify_css' ], [ 'option_slug' => 'delay_js' ] ],
			]
		);
		$this->store->shouldReceive( 'all' )->andReturn(
			[
				[
					'id'      => 'CONFIG--01HZX0000000000000000000BB',
					'started' => 1800,
					'state'   => JobStore::FINAL,
					'step'    => 'done',
					'summary' => null,
				],
				[
					'id'      => self::JOB_ID,
					'started' => 3600,
					'state'   => JobStore::RUNNING,
					'step'    => 'measuring',
					'summary' => null,
				],
			]
		);

		$data = $this->block->get_data();

		$this->assertTrue( $data['available'] );
		$this->assertSame( [], $data['unavailable'] );
		$this->assertTrue( $data['consent'] );
		$this->assertSame( "minify_css\ndelay_js", $data['options_text'] );
		$this->assertSame( 3, $data['max_pages'] );
		$this->assertSame( self::JOB_ID, $data['jobs'][0]['id'] );
		$this->assertSame( 'CONFIG--01HZX0000000000000000000BB', $data['jobs'][1]['id'] );
		$this->assertSame( 'Running', $data['jobs'][0]['state_label'] );
		$this->assertNotSame( '', $data['jobs'][0]['log_url'] );
	}

	public function testShouldSayWhenStartIsAvailableAgainAfterATimedOutStart() {
		$this->service_config->shouldReceive( 'is_available' )->andReturn( true );
		$this->store->shouldReceive( 'active' )->andReturn( [ 'id' => '', 'started' => 3600 ] );

		$this->assertStringContainsString( 'Start is available again at 02:00', $this->block->get_data()['pending_start'] );
	}

	public function testShouldNotAnnounceATimedOutStartForAJobWithAServiceId() {
		$this->service_config->shouldReceive( 'is_available' )->andReturn( true );
		$this->store->shouldReceive( 'active' )->andReturn( [ 'id' => self::JOB_ID, 'started' => 3600 ] );

		$this->assertSame( '', $this->block->get_data()['pending_start'] );
	}
}
