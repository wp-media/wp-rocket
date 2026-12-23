<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Event_Management\Subscriber_Interface;

/**
 * Common (not admin-only) hooks of the settings restore: the cron event that retries a restore or restores a copy
 * left without a job, and the clean-up on deactivation.
 */
class RestoreSubscriber implements Subscriber_Interface {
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
	 * Returns an array of events this subscriber listens to.
	 *
	 * @return array
	 */
	public static function get_subscribed_events() {
		return [
			Restorer::HOOK        => 'restore',
			'rocket_deactivation' => 'deactivate',
		];
	}

	/**
	 * Settles the stale jobs and the kept settings copy when the restore event runs.
	 *
	 * @return void
	 */
	public function restore(): void {
		$this->actions->maybe_abandon_stale();
	}

	/**
	 * Abandons the active jobs and drops the restore event on deactivation. No setting is written.
	 *
	 * @return void
	 */
	public function deactivate(): void {
		$this->actions->deactivate();
	}
}
