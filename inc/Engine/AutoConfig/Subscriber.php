<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Event_Management\Subscriber_Interface;

/**
 * Admin-only entry point of the test: the clean-up when the settings page opens.
 *
 * When that clean-up puts the settings back and changes the row, a GET of the page is redirected once to the same
 * URL, so the form shows the values now stored instead of the ones read before the restore.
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
	 * Abandons the jobs that are too old and settles the settings copy when the settings page opens.
	 *
	 * @return void
	 */
	public function maybe_abandon_stale(): void {
		if ( ! current_user_can( 'rocket_manage_options' ) ) {
			return;
		}

		if ( ! $this->actions->maybe_abandon_stale() ) {
			return;
		}

		if (
			'GET' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '' )
			|| rocket_get_constant( 'WP_CLI', false )
			|| $this->headers_sent()
		) {
			return;
		}

		wp_safe_redirect( add_query_arg( [] ) );
		rocket_get_constant( 'WP_ROCKET_IS_TESTING', false ) ? wp_die() : exit;
	}

	/**
	 * Checks whether the HTTP headers were already sent. Its own method so unit tests can stub it.
	 *
	 * @return bool
	 */
	protected function headers_sent(): bool {
		return headers_sent();
	}
}
