<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Access\Abilities;

use WP_Rocket\Admin\Options;
use WP_REST_Request;
use WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Access\TestCase;

/**
 * Test class covering the abilities the auto-config password runs over the REST API: authentication with core's real
 * Application Password, then the dispatch WordPress does for the run route.
 *
 * @group AutoConfig
 * @group AutoConfigAccess
 * @group Abilities
 */
class Test_Rest extends TestCase {
	/**
	 * Reads the options through the run route of get-options.
	 */
	public function testShouldRunGetOptionsWithTheAutoConfigPassword() {
		$route = $this->run_route( 'wp-rocket/get-options' );

		$this->assertTrue( $this->authenticate( $this->create_password(), $route ) );

		$response = rest_do_request( new WP_REST_Request( 'GET', $route ) );

		$this->assertSame( 200, $response->get_status() );
		// The output is the map of the options itself: no wrapper.
		$this->assertTrue( is_array( $response->get_data() ) || is_object( $response->get_data() ) );
		$this->assertNotInstanceOf( \WP_Error::class, $response->get_data() );
	}

	/**
	 * Empties a list option: the empty list of the JSON body is kept and written.
	 */
	public function testShouldEmptyAListOptionWithSetOption() {
		$options = new Options( 'wp_rocket_' );
		$options->set( 'settings', array_merge( (array) $options->get( 'settings', [] ), [ 'cdn_cnames' => [ 'cdn.example.org' ] ] ) );

		$route = $this->run_route( 'wp-rocket/set-option' );

		$this->assertTrue( $this->authenticate( $this->create_password(), $route ) );

		$response = rest_do_request(
			$this->json_request(
				'POST',
				$route,
				[
					'input' => [
						'option_name'  => 'cdn_cnames',
						'option_value' => [],
						'update_mode'  => 'replace',
					],
				]
			)
		);

		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->assertTrue( $response->get_data()['success'] );
		$this->assertSame( [], (array) $options->get( 'settings', [] )['cdn_cnames'] );
	}

	/**
	 * Serves set-option on POST only, as it is not idempotent: DELETE answers 405.
	 */
	public function testShouldRefuseDeleteOnSetOption() {
		$route = $this->run_route( 'wp-rocket/set-option' );

		$this->assertTrue( $this->authenticate( $this->create_password(), $route ) );

		$response = rest_do_request( new WP_REST_Request( 'DELETE', $route ) );

		$this->assertSame( 405, $response->get_status() );
		$this->assertSame( 'rest_ability_invalid_method', $response->as_error()->get_error_code() );
	}

	/**
	 * Runs the fast lane with the auto-config password: the route is allowed and the caller is recognised.
	 */
	public function testShouldRunTheFastLaneWithTheAutoConfigPassword() {
		add_filter( 'rocket_rucss_fast_lane_enabled', '__return_false' );

		$route = $this->run_route( 'wp-rocket/rucss-fast-lane' );

		$this->assertTrue( $this->authenticate( $this->create_password(), $route ) );

		$response = rest_do_request( $this->json_request( 'POST', $route, [ 'input' => [ 'urls' => [ 'http://example.org/sample-page/' ] ] ] ) );

		$this->assertSame( 200, $response->get_status(), wp_json_encode( $response->get_data() ) );
		$this->assertSame( 'disabled_by_filter', $response->get_data()['pages'][0]['reason'] );

		remove_filter( 'rocket_rucss_fast_lane_enabled', '__return_false' );
	}

	/**
	 * Refuses the fast lane to the user's own password and to a cookie session, as they are not the service.
	 *
	 * @dataProvider provideOtherCallers
	 *
	 * @param bool $with_password Whether the request carries an Application Password of the user.
	 */
	public function testShouldRefuseTheFastLaneToAnotherCaller( $with_password ) {
		add_filter( 'rocket_rucss_fast_lane_enabled', '__return_false' );

		$route = $this->run_route( 'wp-rocket/rucss-fast-lane' );

		if ( $with_password ) {
			[ $password ] = $this->create_other_password();

			$this->assertTrue( $this->authenticate( $password, $route ) );
		} else {
			wp_set_current_user( $this->user_id );
		}

		$response = rest_do_request( $this->json_request( 'POST', $route, [ 'input' => [ 'urls' => [ 'http://example.org/sample-page/' ] ] ] ) );

		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( 'rest_ability_cannot_execute', $response->as_error()->get_error_code() );

		remove_filter( 'rocket_rucss_fast_lane_enabled', '__return_false' );
	}

	/**
	 * Callers that are not the service.
	 *
	 * @return array
	 */
	public function provideOtherCallers() {
		return [
			'the user\'s own password' => [ true ],
			'a cookie session'         => [ false ],
		];
	}

	/**
	 * Builds a JSON request, as the service sends it.
	 *
	 * @param string $method HTTP method.
	 * @param string $route  Route.
	 * @param array  $body   Body.
	 *
	 * @return WP_REST_Request
	 */
	private function json_request( string $method, string $route, array $body ): WP_REST_Request {
		$request = new WP_REST_Request( $method, $route );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( $body ) );

		return $request;
	}
}
