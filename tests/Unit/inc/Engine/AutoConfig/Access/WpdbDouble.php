<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Access;

/**
 * Stand-in for wpdb. Mocking 'wpdb' by name would declare a global wpdb class that the shared fixture then skips.
 */
class WpdbDouble {
	/**
	 * Table prefix of the network.
	 *
	 * @var string
	 */
	public $base_prefix = 'wp_';

	/**
	 * User meta table name.
	 *
	 * @var string
	 */
	public $usermeta = 'wp_usermeta';

	/**
	 * Last database error.
	 *
	 * @var string
	 */
	public $last_error = '';

	public function esc_like( $text ) {}

	public function prepare( $query, ...$args ) {}

	public function get_col( $query ) {}

	public function get_var( $query ) {}

	public function query( $query ) {}

	public function suppress_errors( $suppress = true ) {}
}
