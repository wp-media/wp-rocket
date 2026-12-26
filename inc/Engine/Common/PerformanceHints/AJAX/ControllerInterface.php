<?php
declare( strict_types=1 );

namespace WP_Rocket\Engine\Common\PerformanceHints\AJAX;

interface ControllerInterface {
	/**
	 * Initiates the addition of data.
	 */
	public function add_data(): array;

	/**
	 * Initiates the checking of data.
	 */
	public function check_data(): array;
}
