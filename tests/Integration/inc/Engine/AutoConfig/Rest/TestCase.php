<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\AutoConfig\Rest;

use WP_REST_Request;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Tests\Integration\CapTrait;
use WPMedia\PHPUnit\Integration\RESTfulTestCase;

/**
 * Base of the integration tests dispatching the routes of \WP_Rocket\Engine\AutoConfig\Rest
 */
abstract class TestCase extends RESTfulTestCase {
	use CapTrait;

	const BASE   = '/wp-rocket/v1/auto-config';
	const JOB_ID = 'CONFIG--01HZX0000000000000000000AA';

	public static function set_up_before_class() {
		parent::set_up_before_class();

		self::hasAdminCapBeforeClass();
	}

	public static function tear_down_after_class() {
		self::resetAdminCap();

		parent::tear_down_after_class();
	}

	public function set_up() {
		parent::set_up();

		self::setAdminCap();
		$this->clear_jobs();
		wp_set_current_user( $this->factory()->user->create( [ 'role' => 'administrator' ] ) );
	}

	public function tear_down() {
		$this->clear_jobs();
		delete_user_meta( get_current_user_id(), 'rocket_auto_config_consent' );
		wp_set_current_user( 0 );

		parent::tear_down();
	}

	/**
	 * Dispatches a request on a route of the controller.
	 *
	 * @param string $method HTTP method.
	 * @param string $path   Path after the base of the routes.
	 * @param array  $params Query parameters of a GET, body parameters otherwise.
	 *
	 * @return \WP_REST_Response
	 */
	protected function dispatch( string $method, string $path, array $params = [] ) {
		$request = new WP_REST_Request( $method, self::BASE . $path );
		$request->set_header( 'Content-Type', 'application/x-www-form-urlencoded' );

		if ( 'GET' === $method ) {
			$request->set_query_params( $params );
		} else {
			$request->set_body_params( $params );
		}

		return rest_do_request( $request );
	}

	/**
	 * Replaces the placeholder of a fixture path by the id of the test job.
	 *
	 * @param string $path Path from a fixture.
	 *
	 * @return string
	 */
	protected function resolve_path( string $path ): string {
		return str_replace( '{job}', self::JOB_ID, $path );
	}

	/**
	 * Builds a stored job.
	 *
	 * @param string $state State of the job.
	 *
	 * @return array
	 */
	protected function job( string $state ): array {
		return [
			'id'          => self::JOB_ID,
			'user_id'     => 1,
			'service_url' => 'https://service.example.com',
			'started'     => time(),
			'state'       => $state,
			'step'        => '',
			'error'       => '',
			'summary'     => null,
		];
	}

	// The plugin option functions are discouraged in plugin code; here they read and write what the code under test saved. One targeted ignore each.

	protected function stored_jobs() {
		return get_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	protected function store_jobs( array $jobs ) {
		update_option( JobStore::OPTION, $jobs, false ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	protected function clear_jobs() {
		delete_option( JobStore::OPTION ); // @phpstan-ignore custom.rules.discourageOptionUsage
		delete_option( JobStore::LOCK ); // @phpstan-ignore custom.rules.discourageOptionUsage
	}

	protected function lock_row() {
		global $wpdb;

		return $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", JobStore::LOCK ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}
}
