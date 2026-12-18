<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Event_Management\Subscriber_Interface;

/**
 * Admin-only: shows the test block on the dashboard, inside the Recommendations section.
 *
 * The block renders once: in the Recommendations section, or after it when that section is not printed.
 */
class DashboardSubscriber implements Subscriber_Interface {
	/**
	 * Dashboard block.
	 *
	 * @var DashboardBlock
	 */
	private $block;

	/**
	 * Whether the block was printed on this page.
	 *
	 * @var bool
	 */
	private $rendered = false;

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
			'rocket_dashboard_recommendations_before_list' => 'render_block',
			'rocket_dashboard_content'                     => [ 'render_block', 21 ],
			'rocket_localize_admin_script'                 => 'add_localize_script_data',
		];
	}

	/**
	 * Prints the block for the users who can manage the options.
	 *
	 * @return void
	 */
	public function render_block(): void {
		if ( $this->rendered || ! current_user_can( 'rocket_manage_options' ) ) {
			return;
		}

		$this->rendered = true;
		$this->block->render();
	}

	/**
	 * Adds the texts of the script to the data of the admin script, for the users who can see the block.
	 *
	 * @param array $data Localize script data.
	 *
	 * @return array
	 */
	public function add_localize_script_data( $data ): array {
		$data = (array) $data;

		if ( ! current_user_can( 'rocket_manage_options' ) ) {
			return $data;
		}

		$data['auto_config'] = $this->block->get_strings();

		return $data;
	}
}
