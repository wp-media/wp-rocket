<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\Optimization\RUCSS\Abilities\FastLane;

use WP_Application_Passwords;
use WP_REST_Request;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Tests\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\FastLane::register and its permission check.
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_Register extends TestCase {
	/**
	 * Minimum WordPress version required for the Abilities API.
	 */
	private const MIN_WP_VERSION = '6.9';

	/**
	 * Ability name.
	 */
	private const ABILITY = 'wp-rocket/rucss-fast-lane';

	public function set_up() {
		global $wp_version;

		parent::set_up();

		if ( version_compare( $wp_version, self::MIN_WP_VERSION, '<' ) ) {
			$this->markTestSkipped( 'WordPress Abilities API requires WordPress ' . self::MIN_WP_VERSION . ' or higher.' );
		}
	}

	public function tear_down() {
		unset( $GLOBALS['wp_rest_application_password_uuid'] );
		remove_filter( 'rocket_rucss_fast_lane_enabled', '__return_false' );

		parent::tear_down();
	}

	public function testShouldRegisterTheAbilityInItsCategory() {
		$ability = wp_get_ability( self::ABILITY );

		$this->assertNotNull( $ability );
		$this->assertSame( 'wp-rocket-rucss', $ability->get_category() );
		$this->assertTrue( wp_has_ability_category( 'wp-rocket-rucss' ) );
		$this->assertTrue( $ability->get_meta_item( 'show_in_rest' ) );
		$this->assertTrue( $ability->get_meta()['mcp']['public'] );
		$this->assertSame(
			[
				'readonly'    => false,
				'destructive' => false,
				'idempotent'  => true,
			],
			array_intersect_key( $ability->get_meta()['annotations'], array_flip( [ 'readonly', 'destructive', 'idempotent' ] ) )
		);
		$this->assertSame( 5, $ability->get_input_schema()['properties']['urls']['maxItems'] );
	}

	public function testShouldBeServedOnTheRestRoute() {
		wp_set_current_user( $this->create_user( 'administrator' ) );

		$response = rest_do_request( new WP_REST_Request( 'GET', '/wp-abilities/v1/abilities/' . self::ABILITY ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( self::ABILITY, $response->get_data()['name'] );
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldCheckTheCaller( $config, $expected ) {
		$user_id = $this->create_user( $config['role'] );

		wp_set_current_user( $user_id );

		$uuid = $this->create_password( $user_id, $config['product'] );

		if ( $config['authenticated_uuid'] ) {
			$GLOBALS['wp_rest_application_password_uuid'] = $uuid;
		}

		// The kill-switch keeps the allowed call away from the SaaS.
		add_filter( 'rocket_rucss_fast_lane_enabled', '__return_false' );

		$result = wp_get_ability( self::ABILITY )->execute( [ 'urls' => [ 'http://example.org/sample-page/' ] ] );

		if ( $expected['allowed'] ) {
			$this->assertIsArray( $result );
			$this->assertSame( 'disabled_by_filter', $result['pages'][0]['reason'] );
			$this->assertSame( [], $this->get_http_requests() );

			return;
		}

		$this->assertWPError( $result );
		$this->assertSame( 'ability_invalid_permissions', $result->get_error_code() );
	}

	/**
	 * Creates a real Application Password of the user.
	 *
	 * @param int         $user_id User ID.
	 * @param string|null $product wprocket-ai-config for the auto-configuration's (tracked), wpr-support-agent for another
	 *                             app's, null for one the user made in their profile.
	 *
	 * @return string Its uuid.
	 */
	private function create_password( int $user_id, ?string $product ): string {
		$args = [ 'name' => 'Test password' ];

		if ( 'wprocket-ai-config' === $product ) {
			$args['app_id'] = AppPassword::APP_ID;
		} elseif ( null !== $product ) {
			$args['app_id'] = 'bce5143f-4c09-4737-b5a4-ada947c2e7ec';
		}

		$created = WP_Application_Passwords::create_new_application_password( $user_id, $args );

		if ( 'wprocket-ai-config' === $product ) {
			update_user_meta( $user_id, AppPassword::meta_key(), $created[1]['uuid'] );
		}

		return $created[1]['uuid'];
	}

	/**
	 * Creates a user, administrators getting the WP Rocket capability.
	 *
	 * @param string $role Role.
	 *
	 * @return int
	 */
	private function create_user( string $role ): int {
		get_role( 'administrator' )->add_cap( 'rocket_manage_options' );

		return self::factory()->user->create( [ 'role' => $role ] );
	}
}
