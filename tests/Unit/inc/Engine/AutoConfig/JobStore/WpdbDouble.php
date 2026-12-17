<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

/**
 * Stand-in for wpdb that does not define a global wpdb class for the other tests.
 */
class WpdbDouble {
	/**
	 * Options table name.
	 *
	 * @var string
	 */
	public $options = 'wp_options';

	public function prepare( $query, ...$args ) {}

	public function query( $query ) {}

	public function get_var( $query ) {}

	public function delete( $table, $where ) {}
}
