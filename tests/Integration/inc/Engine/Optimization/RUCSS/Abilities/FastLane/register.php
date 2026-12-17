<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\Optimization\RUCSS\Abilities\FastLane;

use WP_REST_Request;
use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordGuard;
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
		$this->assertFalse( $ability->get_meta_item( 'show_in_rest' ) );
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

	public function testShouldBeHiddenFromTheRestRoute() {
		wp_set_current_user( $this->create_user( 'administrator' ) );

		$response = rest_do_request( new WP_REST_Request( 'GET', '/wp-abilities/v1/abilities/' . self::ABILITY ) );

		$this->assertSame( 404, $response->get_status() );
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldCheckTheCaller( $config, $expected ) {
		$user_id = $this->create_user( $config['role'] );

		wp_set_current_user( $user_id );

		if ( null !== $config['product'] ) {
			update_user_meta( $user_id, AppPasswordGuard::build_meta_key( $config['product'] ), $config['uuid'] );
		}

		if ( $config['authenticated_uuid'] ) {
			$GLOBALS['wp_rest_application_password_uuid'] = $config['uuid'];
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
