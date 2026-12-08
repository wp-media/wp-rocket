<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Event_Management\Subscriber_Interface;

/**
 * Registers the REST routes of the test.
 */
class RESTSubscriber implements Subscriber_Interface {
	/**
	 * Rest controller.
	 *
	 * @var Rest
	 */
	private $rest;

	/**
	 * Constructor.
	 *
	 * @param Rest $rest Rest controller.
	 */
	public function __construct( Rest $rest ) {
		$this->rest = $rest;
	}

	/**
	 * Returns an array of events that this subscriber wants to listen to.
	 *
	 * @return array
	 */
	public static function get_subscribed_events() {
		return [
			'rest_api_init' => 'register_routes',
		];
	}

	/**
	 * Registers the REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		$this->rest->register_routes();
	}
}
