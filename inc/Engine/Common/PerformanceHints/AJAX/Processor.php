<?php
declare( strict_types=1 );

namespace WP_Rocket\Engine\Common\PerformanceHints\AJAX;

use WP_Rocket\Engine\Common\PerformanceHints\Frontend\PageHosts;

class Processor {
	/**
	 * Array of Factories.
	 *
	 * @var array
	 */
	private $factories;

	/**
	 * Instantiate the class
	 *
	 * @param array $factories Array of factories.
	 */
	public function __construct( array $factories ) {
		$this->factories = $factories;
	}

	/**
	 * Checks existing data for various performance hints feature using their factories,
	 * then encodes the result in a single instance.
	 *
	 * @return void
	 */
	public function check_data(): void {
		if ( ! $this->is_site_url_posted() ) {
			wp_send_json_error( 'not allowed' );
		} else {
			wp_send_json_success( $this->get_payload( $this->factories, 'check_data' ) );
		}
	}

	/**
	 * Adds performance hints data to DB.
	 *
	 * @return void
	 */
	public function add_data() {
		if ( ! $this->is_site_url_posted() ) {
			wp_send_json_error( 'not allowed' );
		} else {
			wp_send_json_success( $this->get_payload( $this->factories, 'add_data' ) );
		}
	}

	/**
	 * Checks that the page URL posted by the beacon is on this site.
	 *
	 * The beacon endpoint is public, so the URL a row is stored for comes from the request. The real beacon posts the
	 * page URL the server gave it (home_url() based); anything on another host is rejected before any feature stores it.
	 * Hosts of the language domains (WPML, Polylang...) are accepted too.
	 *
	 * @return bool
	 */
	private function is_site_url_posted(): bool {
		check_ajax_referer( 'rocket_beacon', 'rocket_beacon_nonce' );

		$url    = isset( $_POST['url'] ) && is_string( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		$host   = wp_parse_url( $url, PHP_URL_HOST );

		if ( ! is_string( $host ) || ! is_string( $scheme ) || ! in_array( strtolower( $scheme ), [ 'http', 'https' ], true ) ) {
			return false;
		}

		$site_hosts = array_merge(
			[
				wp_parse_url( home_url(), PHP_URL_HOST ),
				wp_parse_url( site_url(), PHP_URL_HOST ),
			],
			(array) get_rocket_i18n_host()
		);

		// Both forms of an internationalized host (Unicode and punycode) are the same host.
		$site_hosts = array_map( [ PageHosts::class, 'normalize_host' ], array_filter( $site_hosts, 'is_string' ) );

		return in_array( PageHosts::normalize_host( $host ), $site_hosts, true );
	}

	/**
	 * Gets the response for ajax request.
	 *
	 * @param array  $factories Array of factories.
	 * @param string $method Ajax product method name.
	 * @return array
	 */
	private function get_payload( array $factories, string $method ): array {
		$payload = [];

		foreach ( $factories as $factory ) {
			$payload = array_merge( $payload, $factory->get_ajax_controller()->$method() );
		}

		return $payload;
	}
}
