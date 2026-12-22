<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\CDN\RocketCDN\DataManagerSubscriber;

use WP_Error;
use WP_Rocket\Engine\CDN\RocketCDN\APIClient;
use WP_Rocket\Engine\License\API\UserClient;
use WP_Rocket\Tests\Integration\AdminTestCase;
use WP_Rocket\Tests\Integration\DBTrait;

/**
 * Test class covering \WP_Rocket\Engine\CDN\RocketCDN\DataManagerSubscriber::handle_rocketcdn_checkout_parameter
 *
 * @group AdminOnly
 * @group RocketCDN
 */
class Test_HandleRocketcdnCheckoutParameter extends AdminTestCase {
	use DBTrait;
	/**
	 * Original $_GET superglobal.
	 *
	 * @var array
	 */
	private $original_get;

	/**
	 * Original request URI.
	 *
	 * @var string|null
	 */
	private $original_request_uri;

	/**
	 * DataManagerSubscriber instance.
	 *
	 * @var \WP_Rocket\Engine\CDN\RocketCDN\DataManagerSubscriber
	 */
	private $subscriber;

	/**
	 * Installs the RocketCDN page-list table once for the class.
	 *
	 * @return void
	 */
	public static function set_up_before_class() {
		parent::set_up_before_class();
		self::installRocketCDNTable();
	}

	/**
	 * Uninstalls the RocketCDN page-list table after the class.
	 *
	 * @return void
	 */
	public static function tear_down_after_class() {
		self::uninstallRocketCDNTable();
		parent::tear_down_after_class();
	}

	/**
	 * Set up test fixtures.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Test setup, not processing form data.
		$this->original_get = $_GET;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Saved as is to be restored.
		$this->original_request_uri = $_SERVER['REQUEST_URI'] ?? null;

		// Clean state.
		delete_option( 'rocketcdn_user_token' );
		delete_transient( 'wp_rocket_customer_data' );
		delete_transient( 'wpr_user_information_timeout_active' );
		delete_transient( 'wpr_user_information_timeout' );
		// The purchase-tracked lock (see DataManagerSubscriber::activate_pro_and_track())
		// is a real transient - clear it so an activation in one data set doesn't silently
		// skip enable()/tracking in the next one within this same test run.
		delete_transient( 'rocketcdn_purchase_tracked' );
		self::truncateRocketCDNTable();

		// Get the subscriber from container.
		$container        = apply_filters( 'rocket_container', null );
		$this->subscriber = $container->get( 'rocketcdn_data_manager_subscriber' );
	}

	/**
	 * Tear down test fixtures.
	 *
	 * @return void
	 */
	public function tear_down() {
		$_GET = $this->original_get;

		if ( null === $this->original_request_uri ) {
			unset( $_SERVER['REQUEST_URI'] );
		} else {
			$_SERVER['REQUEST_URI'] = $this->original_request_uri;
		}

		delete_option( 'rocketcdn_user_token' );
		delete_transient( 'wp_rocket_customer_data' );
		delete_transient( 'rocketcdn_purchase_tracked' );
		self::truncateRocketCDNTable();

		// Reset any cdn_type/cdn a test case may have persisted, so it doesn't bleed
		// into other tests.
		$settings = apply_filters( 'rocket_container', null )->get( 'options_api' )->get( 'settings', [] );
		unset( $settings['cdn_state'], $settings['cdn'], $settings['cdn_type'] );
		apply_filters( 'rocket_container', null )->get( 'options_api' )->set( 'settings', $settings );

		parent::tear_down();
	}

	/**
	 * Test handle_rocketcdn_checkout_parameter method.
	 *
	 * @dataProvider configTestData
	 *
	 * @param array $config   Test configuration.
	 * @param array $expected Expected results.
	 * @return void
	 */
	public function testHandleRocketcdnCheckoutParameter( $config, $expected ) {
		// Set up user with proper role.
		$user_id = self::factory()->user->create( [ 'role' => $config['user_role'] ] );
		wp_set_current_user( $user_id );
		if ( 'administrator' === $config['user_role'] ) {
			$user = wp_get_current_user();
			$user->add_cap( 'rocket_manage_options' );
		}

		// Set up GET parameter.
		if ( $config['parameter_set'] ) {
			$_GET['rocketcdn_checkout'] = 'true';
		} else {
			unset( $_GET['rocketcdn_checkout'] );
		}

		$request_uri = '/wp-admin/options-general.php?page=wprocket&rocketcdn_checkout=true';

		if ( isset( $config['source'] ) ) {
			$_GET['rocketcdn_source'] = $config['source'];
			$request_uri             .= '&rocketcdn_source=' . $config['source'];
		} else {
			unset( $_GET['rocketcdn_source'] );
		}

		$_SERVER['REQUEST_URI'] = $request_uri;

		// Set up existing token if needed.
		if ( isset( $config['existing_token'] ) ) {
			update_option( 'rocketcdn_user_token', $config['existing_token'] );
		}

		// Set up user data if provided.
		if ( isset( $config['user_data'] ) ) {
			set_transient( 'wp_rocket_customer_data', (object) $config['user_data'] );
		}

		// flush_cache() + get_user_data() run for every data set, regardless of activation.
		$this->config['http'][ UserClient::USER_ENDPOINT ] = isset( $config['user_data'] )
			? [
				'response' => [ 'code' => 200 ],
				'body'     => wp_json_encode( $config['user_data'] ),
			]
			: new WP_Error( 'http_request_failed', 'Mocked.' );

		if ( isset( $config['api_activation_success'] ) ) {
			$website_id = $config['user_data']['rocketcdn']['rocketcdn_website_id'];

			$this->config['http'][ APIClient::ROCKETCDN_API . 'website/' . $website_id . '/' ] = $config['api_activation_success']
				? [
					'response' => [ 'code' => 200 ],
					'body'     => wp_json_encode( [ 'success' => true ] ),
				]
				: [
					'response' => [ 'code' => 500 ],
					'body'     => wp_json_encode( [ 'error' => 'Internal server error' ] ),
				];
		}

		if ( isset( $config['api_subscription_data'] ) ) {
			$subscription_data                                  = $config['api_subscription_data'];
			$subscription_data['subscription_next_date_update'] = gmdate(
				'Y-m-d H:i:s',
				strtotime( $subscription_data['subscription_next_date_update'] )
			);

			$this->config['http'][ sprintf( '%1$ssubscription/%2$s/status', APIClient::ROCKETCDN_API, 'example.org' ) ] = [
				'response' => [ 'code' => 200 ],
				'body'     => wp_json_encode( $subscription_data ),
			];
		}

		// Set an initial cdn_type before checkout, if configured (Task 8.2 regression).
		// Write straight through options_api (live get_option()/update_option()), not
		// a request-scoped Options_Data snapshot, so it's reliably visible to the
		// subscriber under test regardless of when its own instance was built.
		if ( isset( $config['initial_cdn_type'] ) ) {
			$options_api          = apply_filters( 'rocket_container', null )->get( 'options_api' );
			$settings             = $options_api->get( 'settings', [] );
			$settings['cdn_type'] = $config['initial_cdn_type'];
			$options_api->set( 'settings', $settings );
		}

		// Prefill the page-list table, if configured (page-list preservation regression).
		if ( ! empty( $config['prefill_pages'] ) ) {
			$query = apply_filters( 'rocket_container', null )->get( 'rocketcdn_query' );

			for ( $i = 1; $i <= $config['prefill_pages']; $i++ ) {
				$query->add_item(
					[
						'url'           => "http://example.org/page-{$i}",
						'title'         => "Page {$i}",
						'modified'      => current_time( 'mysql' ),
						'last_accessed' => current_time( 'mysql' ),
					]
				);
			}
		}

		$page_count_before = ! empty( $config['prefill_pages'] )
			? apply_filters( 'rocket_container', null )->get( 'rocketcdn_query' )->get_total_count( false )
			: null;

		// The method always ends in a redirect (wp_die() in test env), so catch it locally
		// instead of using expectException(): that would unwind the stack past every
		// assertion below before it runs, silently making them all dead code.
		$redirected     = false;
		$redirect_url   = null;
		$tracked_source = null;

		// Returning an empty location prevents headers from being sent.
		$capture_redirect = function ( $location ) use ( &$redirect_url ) {
			$redirect_url = $location;

			return '';
		};

		$capture_source = function ( $event_name, $event_data ) use ( &$tracked_source ) {
			if ( 'RocketCDN Pro Activated' === $event_name ) {
				$tracked_source = $event_data['source'];
			}
		};

		add_filter( 'wp_redirect', $capture_redirect );
		add_action( 'rocket_mixpanel_track_event', $capture_source, 10, 2 );

		try {
			$this->subscriber->handle_rocketcdn_checkout_parameter();
		} catch ( \WPDieException $e ) {
			$redirected = true;
		}

		remove_filter( 'wp_redirect', $capture_redirect );
		remove_action( 'rocket_mixpanel_track_event', $capture_source, 10 );

		if ( isset( $expected['expects_redirect'] ) && $expected['expects_redirect'] ) {
			$this->assertTrue( $redirected, 'Expected handle_rocketcdn_checkout_parameter() to redirect.' );
		}

		// Assert results based on expected outcome.
		if ( isset( $expected['redirect_url'] ) ) {
			$this->assertSame( $expected['redirect_url'], $redirect_url );
		}

		if ( isset( $expected['tracked_source'] ) ) {
			$this->assertSame( $expected['tracked_source'], $tracked_source );
		}

		if ( isset( $expected['token_stored'] ) && false === $expected['token_stored'] ) {
			$this->assertFalse( get_option( 'rocketcdn_user_token' ) );
		}

		if ( isset( $expected['token_value'] ) ) {
			$this->assertSame( $expected['token_value'], get_option( 'rocketcdn_user_token' ) );
		}

		if ( isset( $expected['cdn_enabled'] ) ) {
			$settings = get_option( 'wp_rocket_settings' );

			if ( $expected['cdn_enabled'] ) {
				$this->assertArrayHasKey( 'cdn', $settings );
				$this->assertEquals( 1, $settings['cdn'] );
			} else {
				// enable() is only called from the activation-success branch, so its absence
				// here proves is_wp_error( $activation_result ) correctly short-circuited.
				$this->assertArrayNotHasKey( 'cdn', (array) $settings );
			}
		}

		if ( isset( $expected['cdn_type'] ) ) {
			$settings = apply_filters( 'rocket_container', null )->get( 'options_api' )->get( 'settings', [] );
			$this->assertArrayHasKey( 'cdn_type', $settings );
			$this->assertSame( $expected['cdn_type'], $settings['cdn_type'] );
		}

		if ( isset( $expected['page_count_unchanged'] ) && $expected['page_count_unchanged'] ) {
			$page_count_after = apply_filters( 'rocket_container', null )->get( 'rocketcdn_query' )->get_total_count( false );
			$this->assertSame( $page_count_before, $page_count_after );
		}
	}
}
