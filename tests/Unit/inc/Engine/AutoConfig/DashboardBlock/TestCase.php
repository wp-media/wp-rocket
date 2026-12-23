<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\DashboardBlock;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\DataManager;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Overrides\Overrides;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Engine\AutoConfig\DashboardBlock;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Engine\AutoConfig\OptionList;
use WP_Rocket\Tests\Unit\TestCase as UnitTestCase;

/**
 * Shared setup of the tests covering \WP_Rocket\Engine\AutoConfig\DashboardBlock.
 *
 * A scenario 'config' can hold, each one setting what the collaborators answer (the defaults are a user without consent,
 * no job, tracked and completed recommendations, none cached):
 * - 'recommendations': what the data manager returns, false when none are cached.
 * - 'coming_soon': what the rocket_auto_config_coming_soon_options filter returns.
 * - 'options': what the rocket_auto_config_options filter returns.
 * - 'tracked' and 'status': what the data manager says about the tracked pages and the recommendations.
 * - 'available': whether the service is available.
 * - 'reason': the config's unavailable reason.
 * - 'consent': whether the current user gave consent.
 * - 'jobs': the kept jobs, whose 'state' is the name of a JobStore constant.
 * - 'active': the active job, null when none.
 * - 'saveable': what the store answers to is_saveable().
 */
abstract class TestCase extends UnitTestCase {
	protected $service_config;
	protected $store;
	protected $credentials;
	protected $data_manager;
	protected $overrides;
	protected $block;

	public function set_up() {
		parent::set_up();

		if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
			define( 'HOUR_IN_SECONDS', 3600 );
		}

		Functions\when( '__' )->returnArg();
		Functions\when( 'get_current_user_id' )->justReturn( 7 );
		Functions\when( 'rest_url' )->returnArg();
		Functions\when( 'wp_create_nonce' )->justReturn( 'nonce' );
		Functions\when( 'add_query_arg' )->alias(
			function ( $name, $value, $url ) {
				return $url . '?' . $name . '=' . $value;
			}
		);
		Functions\when( 'esc_url_raw' )->returnArg();
		Functions\when( 'wp_date' )->alias(
			function ( $format, $timestamp ) {
				return gmdate( $format, $timestamp );
			}
		);

		$this->service_config = Mockery::mock( Config::class );
		$this->store          = Mockery::mock( JobStore::class );
		$this->credentials    = Mockery::mock( Credentials::class );
		$this->data_manager   = Mockery::mock( DataManager::class );
		$this->overrides      = Mockery::mock( Overrides::class );
		$this->block          = new DashboardBlock( '/templates', $this->service_config, $this->store, $this->credentials, $this->data_manager, new OptionList( $this->data_manager, $this->overrides ) );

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
		$this->store->shouldReceive( 'is_saveable' )->andReturn( false )->byDefault();
		$this->credentials->shouldReceive( 'has_consent' )->with( 7 )->andReturn( false )->byDefault();
		$this->data_manager->shouldReceive( 'has_tracked_pages' )->andReturn( true )->byDefault();
		$this->data_manager->shouldReceive( 'get_status' )->andReturn( 'completed' )->byDefault();
		$this->data_manager->shouldReceive( 'get_recommendations' )->andReturn( false )->byDefault();
	}

	/**
	 * Sets what the collaborators answer from a scenario 'config'.
	 *
	 * @param array $config Scenario config.
	 */
	protected function givenConfig( array $config ): void {
		if ( array_key_exists( 'recommendations', $config ) ) {
			$this->data_manager->shouldReceive( 'get_recommendations' )->andReturn( $config['recommendations'] );
		}

		if ( array_key_exists( 'coming_soon', $config ) ) {
			Filters\expectApplied( 'rocket_auto_config_coming_soon_options' )->andReturn( $config['coming_soon'] );
		}

		if ( array_key_exists( 'options', $config ) ) {
			Filters\expectApplied( 'rocket_auto_config_options' )->andReturn( $config['options'] );
		}

		if ( array_key_exists( 'tracked', $config ) ) {
			$this->data_manager->shouldReceive( 'has_tracked_pages' )->andReturn( $config['tracked'] );
		}

		if ( array_key_exists( 'status', $config ) ) {
			$this->data_manager->shouldReceive( 'get_status' )->andReturn( $config['status'] );
		}

		if ( array_key_exists( 'available', $config ) ) {
			$this->service_config->shouldReceive( 'is_available' )->andReturn( $config['available'] );
		}

		if ( array_key_exists( 'reason', $config ) ) {
			$this->service_config->shouldReceive( 'unavailable_reason' )->andReturn( $config['reason'] );
		}

		if ( array_key_exists( 'consent', $config ) ) {
			$this->credentials->shouldReceive( 'has_consent' )->with( 7 )->andReturn( $config['consent'] );
		}

		if ( array_key_exists( 'jobs', $config ) ) {
			$this->store->shouldReceive( 'all' )->andReturn(
				array_map(
					function ( $job ) {
						$job['state'] = constant( JobStore::class . '::' . $job['state'] );

						return $job;
					},
					$config['jobs']
				)
			);
		}

		if ( array_key_exists( 'saveable', $config ) ) {
			$this->store->shouldReceive( 'is_saveable' )->andReturn( $config['saveable'] );
		}

		if ( array_key_exists( 'active', $config ) ) {
			$this->store->shouldReceive( 'active' )->andReturn( $config['active'] );
		}
	}
}
