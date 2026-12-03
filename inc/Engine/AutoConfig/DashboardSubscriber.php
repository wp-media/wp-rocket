<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Event_Management\Subscriber_Interface;

/**
 * Admin-only: shows the test block on the dashboard, after the recommendations.
 */
class DashboardSubscriber implements Subscriber_Interface {
	/**
	 * Dashboard block.
	 *
	 * @var DashboardBlock
	 */
	private $block;

	/**
	 * Constructor.
	 *
	 * @param DashboardBlock $block Dashboard block.
	 */
	public function __construct( DashboardBlock $block ) {
		$this->block = $block;
	}

	/**
	 * Returns an array of events that this subscriber wants to listen to.
	 *
	 * @return array
	 */
	public static function get_subscribed_events() {
		return [
			'rocket_dashboard_content' => [ 'render_block', 21 ],
		];
	}

	/**
	 * Prints the block for the users who can manage the options.
	 *
	 * @return void
	 */
	public function render_block(): void {
		if ( ! current_user_can( 'rocket_manage_options' ) ) {
			return;
		}

		$this->block->render();
	}
}
