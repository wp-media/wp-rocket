<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\License\Subscriber;

use WP_Rocket\Tests\Integration\AjaxTestCase;
use WP_Rocket\Tests\Integration\IsolateHookTrait;

/**
 * Test class covering \WP_Rocket\Engine\License\Subscriber::dismiss_promo_banner
 *
 * @group  AdminOnly
 * @group  License
 */
class Test_DismissPromoBanner extends AjaxTestCase {
	use IsolateHookTrait;

	/**
	 * User's ID.
	 * @var int
	 */
	private static $user_id = 0;

	/**
	 * Set up the User ID before tests start.
	 */
	public static function wpSetUpBeforeClass( $factory ) {
		$role = get_role( 'administrator' );
		$role->add_cap( 'rocket_manage_options' );

		self::$user_id = $factory->user->create( [ 'role' => 'administrator' ] );
	}

	public function set_up() {
		parent::set_up();

		wp_set_current_user( self::$user_id );
		$this->action = 'rocket_dismiss_promo';

		$this->unregisterAllCallbacks( 'admin_init' );
	}

	public function tear_down() {
		delete_transient( 'rocket_promo_banner_' . self::$user_id );
		$this->restoreWpHook( 'admin_init' );

		parent::tear_down();
	}

	public function testCallbackIsRegistered() {
		$this->assertTrue( has_action( 'wp_ajax_rocket_dismiss_promo' ) );

		global $wp_filter;
		$obj = $wp_filter['wp_ajax_rocket_dismiss_promo'];
		$callback_registration = current( $obj->callbacks[10] );
		$this->assertEquals( 'dismiss_promo_banner', $callback_registration['function'][1] );
	}

	public function testShouldSetTransientWhenValid() {
		$_POST['nonce']  = wp_create_nonce( 'rocket-ajax' );
		$_POST['action'] = 'rocket_dismiss_promo';

		$this->callAjaxAction();

		$this->assertTrue( (bool) get_transient( 'rocket_promo_banner_' . self::$user_id ) );
	}

	public function testShouldFireDismissedHookOnce() {
		$banners = [];
		add_action(
			'rocket_mixpanel_track_event',
			function ( $event, $data ) use ( &$banners ): void {
				$banners[] = [ $event, $data ];
			},
			10,
			2
		);

		$_POST['nonce']  = wp_create_nonce( 'rocket-ajax' );
		$_POST['action'] = 'rocket_dismiss_promo';

		$response = $this->callAjaxAction();

		$this->assertTrue( $response->success );
		$this->assertSame( [ [ 'Dashboard Banner Dismissed', [ 'banner' => 'promo' ] ] ], $banners );
	}
}
