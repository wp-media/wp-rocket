<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Admin\Options;
use WP_Rocket\Engine\Activation\ActivationInterface;

/**
 * Schedules the restore event again on activation when a settings copy was kept, as deactivation drops the event.
 *
 * Runs in the activation container, where no other AutoConfig service exists: it only needs the options API.
 */
class RestoreActivation implements ActivationInterface {
	/**
	 * Options API.
	 *
	 * @var Options
	 */
	private $options_api;

	/**
	 * Constructor.
	 *
	 * @param Options $options_api Options API.
	 */
	public function __construct( Options $options_api ) {
		$this->options_api = $options_api;
	}

	/**
	 * Performs these actions during the plugin activation.
	 *
	 * @return void
	 */
	public function activate() {
		add_action( 'rocket_activation', [ $this, 'reschedule' ] );
	}

	/**
	 * Schedules the restore event now when a settings copy is kept and no event is queued.
	 *
	 * @return void
	 */
	public function reschedule(): void {
		if ( ! is_array( $this->options_api->get( Snapshot::OPTION ) ) || false !== wp_next_scheduled( Restorer::HOOK ) ) {
			return;
		}

		wp_schedule_single_event( time(), Restorer::HOOK );
	}
}
