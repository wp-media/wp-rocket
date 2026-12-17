<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Event_Management\Subscriber_Interface;

/**
 * Admin-only entry point of the test: the clean-up when the settings page opens.
 */
class Subscriber implements Subscriber_Interface {
	/**
	 * Actions.
	 *
	 * @var Actions
	 */
	private $actions;

	/**
	 * Constructor.
	 *
	 * @param Actions $actions Actions.
	 */
	public function __construct( Actions $actions ) {
		$this->actions = $actions;
	}

	/**
	 * Returns an array of events that this subscriber wants to listen to.
	 *
	 * @return array
	 */
	public static function get_subscribed_events() {
		return [
			'load-settings_page_wprocket' => 'maybe_abandon_stale',
		];
	}

	/**
	 * Abandons the jobs that are too old when the settings page opens.
	 *
	 * @return void
	 */
	public function maybe_abandon_stale(): void {
		if ( ! current_user_can( 'rocket_manage_options' ) ) {
			return;
		}

		$this->actions->maybe_abandon_stale();
	}
}
