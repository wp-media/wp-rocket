<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Rest;

use Mockery;
use ReflectionProperty;
use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\AutoConfig\Actions;
use WP_Rocket\Engine\AutoConfig\Config;
use WP_Rocket\Engine\AutoConfig\OptionList;
use WP_Rocket\Engine\AutoConfig\Rest;
use WP_Rocket\Engine\AutoConfig\Restorer;

/**
 * Test class covering the jobs route of \WP_Rocket\Engine\AutoConfig\Rest::start
 *
 * A scenario 'config' holds the 'params' sent and whether the feature is 'unavailable'. A 'refuse' scenario runs the
 * real Start on a site where the feature is available (Config and OptionList stubbed), up to the settings copy:
 * 'snapshot' when the copy cannot be written, 'restore' when the copy of an earlier test cannot be put back.
 *
 * @uses \WP_Rocket\Engine\AutoConfig\Actions
 * @uses \WP_Rocket\Engine\AutoConfig\Config
 * @uses \WP_Rocket\Engine\AutoConfig\Credentials
 * @uses \WP_Rocket\Engine\AutoConfig\JobStore
 * @uses \WP_Rocket\Engine\AutoConfig\Restorer
 * @uses \WP_Rocket\Engine\AutoConfig\Snapshot
 *
 * @group AutoConfig
 */
class Test_StartRoute extends TestCase {
	const SNAPSHOT = 'wp_rocket_auto_config_snapshot';

	private $rest;
	private $original_actions;

	public function tear_down() {
		global $wpdb;

		remove_filter( 'wp_is_application_passwords_available', '__return_false' );
		remove_filter( 'pre_option_' . self::SNAPSHOT, [ $this, 'block_snapshot' ] );
		remove_filter( 'query', [ $this, 'fail_settings_update' ] );
		$wpdb->suppress_errors( false );

		if ( null !== $this->rest ) {
			$this->actions_property()->setValue( $this->rest, $this->original_actions );
			$this->rest = null;
			apply_filters( 'rocket_container', null )->get( 'auto_config_credentials' )->withdraw_consent( get_current_user_id() );
		}

		delete_option( self::SNAPSHOT ); // @phpstan-ignore custom.rules.discourageOptionUsage
		wp_clear_scheduled_hook( Restorer::HOOK );

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		if ( $config['unavailable'] ) {
			// Application passwords off makes the feature unavailable whatever the environment of the run.
			add_filter( 'wp_is_application_passwords_available', '__return_false' );
		}

		if ( isset( $config['refuse'] ) ) {
			$this->use_available_start();
			$this->arrange_refusal( $config['refuse'] );
		}

		$response = $this->dispatch( 'POST', '/jobs', $config['params'] );
		$data     = $response->get_data();

		remove_filter( 'query', [ $this, 'fail_settings_update' ] );

		$this->assertSame( $expected['status'], $response->get_status() );
		$this->assertSame( $expected['code'], $data['code'] );

		if ( isset( $expected['success'] ) ) {
			$this->assertSame( $expected['success'], $data['success'] );
			$this->assertNotSame( '', $data['message'] );
		}

		if ( isset( $expected['message'] ) ) {
			$this->assertSame( $expected['message'], $data['message'] );
		}

		$this->assertFalse( $this->stored_jobs() );
		$this->assertNull( $this->lock_row() );
	}

	/**
	 * Makes the row of the copy look taken, so a new copy cannot be added.
	 *
	 * @return string
	 */
	public function block_snapshot() {
		return 'taken by another request';
	}

	/**
	 * Breaks the write of the settings row, as a database failure would.
	 *
	 * @param string $query SQL query.
	 *
	 * @return string
	 */
	public function fail_settings_update( $query ) {
		global $wpdb;

		if ( 0 === strpos( $query, "UPDATE `{$wpdb->options}`" ) && false !== strpos( $query, "'wp_rocket_settings'" ) ) {
			return "UPDATE `{$wpdb->prefix}rocket_no_such_table` SET a = 1";
		}

		return $query;
	}

	/**
	 * Sets up the refusal of a scenario.
	 *
	 * @param string $refuse 'snapshot' or 'restore'.
	 */
	private function arrange_refusal( string $refuse ): void {
		global $wpdb;

		if ( 'snapshot' === $refuse ) {
			add_filter( 'pre_option_' . self::SNAPSHOT, [ $this, 'block_snapshot' ] );

			return;
		}

		// A copy left by a test with no job any more, due and younger than a day, whose write fails.
		$options_api = new Options( 'wp_rocket_' );
		$options_api->set( 'settings', array_merge( (array) $options_api->get( 'settings', [] ), [ 'lazyload' => 1 ] ) );
		add_option(
			self::SNAPSHOT,
			[
				'ref'      => '0f8fad5b-d9cb-469f-a165-70867728950e',
				'taken'    => time() - 2 * HOUR_IN_SECONDS,
				'values'   => [ 'lazyload' => 0 ],
				'absent'   => [],
				'attempts' => 0,
				'next_try' => 0,
			],
			'',
			false
		);
		$wpdb->suppress_errors( true );
		add_filter( 'query', [ $this, 'fail_settings_update' ] );
	}

	/**
	 * Gives the route a real Start on a site where the feature is available.
	 */
	private function use_available_start(): void {
		$container = apply_filters( 'rocket_container', null );

		$config = Mockery::mock( Config::class );
		$config->shouldReceive( 'is_available' )->andReturn( true );
		$config->shouldReceive( 'get_url' )->andReturn( 'https://service.example.com' );

		$option_list = Mockery::mock( OptionList::class );
		$option_list->shouldReceive( 'get_prefill_options' )->andReturn( [ 'lazyload' ] );

		$this->rest             = $container->get( 'auto_config_rest' );
		$this->original_actions = $this->actions_property()->getValue( $this->rest );

		$this->actions_property()->setValue(
			$this->rest,
			new Actions(
				$config,
				$container->get( 'auto_config_credentials' ),
				$container->get( 'auto_config_client' ),
				$container->get( 'auto_config_job_store' ),
				$option_list,
				$container->get( 'auto_config_target_selector' ),
				$container->get( 'auto_config_context_builder' ),
				$container->get( 'auto_config_snapshot' ),
				$container->get( 'auto_config_restorer' ),
				$container->get( 'auto_config_token' )
			)
		);

		// Start checks the consent first: the refusals tested here come after it.
		$container->get( 'auto_config_credentials' )->grant_consent( get_current_user_id() );
	}

	/**
	 * Gets the Actions property of the controller.
	 *
	 * @return ReflectionProperty
	 */
	private function actions_property(): ReflectionProperty {
		$property = new ReflectionProperty( Rest::class, 'actions' );
		$property->setAccessible( true );

		return $property;
	}
}
