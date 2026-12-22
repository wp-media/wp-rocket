<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Event_Management\Subscriber_Interface;

/**
 * Admin-only: adds the Logs page to the Tools group of the settings menu and prints it.
 */
class LogsSubscriber implements Subscriber_Interface {
	/**
	 * Logs page.
	 *
	 * @var LogsPage
	 */
	private $page;

	/**
	 * Constructor.
	 *
	 * @param LogsPage $page Logs page.
	 */
	public function __construct( LogsPage $page ) {
		$this->page = $page;
	}

	/**
	 * Returns an array of events that this subscriber wants to listen to.
	 *
	 * @return array
	 */
	public static function get_subscribed_events() {
		return [
			'rocket_settings_menu_navigation' => 'add_menu_item',
			'rocket_settings_pages_content'   => 'render_page',
		];
	}

	/**
	 * Adds the Logs item to the settings menu, for the users who can manage the options and only with a valid license,
	 * as the page content is printed only then.
	 *
	 * @param array $navigation Items of the menu.
	 *
	 * @return array
	 */
	public function add_menu_item( $navigation ): array {
		$navigation = (array) $navigation;

		if ( ! current_user_can( 'rocket_manage_options' ) || ! rocket_valid_key() ) {
			return $navigation;
		}

		$navigation['logs'] = [
			'id'               => 'logs',
			'title'            => __( 'Logs', 'rocket' ),
			'menu_description' => __( 'History of your tests', 'rocket' ),
			'group'            => 'tools',
		];

		return $navigation;
	}

	/**
	 * Prints the page for the users who can manage the options.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'rocket_manage_options' ) ) {
			return;
		}

		$this->page->render();
	}
}
