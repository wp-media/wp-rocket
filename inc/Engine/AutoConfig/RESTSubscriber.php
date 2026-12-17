<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_REST_Request;
use WP_REST_Response;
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
			'rest_api_init'          => 'register_routes',
			'rest_pre_serve_request' => [ 'serve_text', 10, 3 ],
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

	/**
	 * Filters rest_pre_serve_request: lets the controller print the log as plain text.
	 *
	 * @param bool             $served  Whether the request was already served.
	 * @param WP_REST_Response $result  Response being served.
	 * @param WP_REST_Request  $request Request.
	 *
	 * @return bool
	 */
	public function serve_text( $served, $result, $request ) {
		return $this->rest->serve_text( $served, $result, $request );
	}
}
