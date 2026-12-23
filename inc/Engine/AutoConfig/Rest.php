<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * REST entry points of the test: consent, start, status, cancel, save and log, all under wp-rocket/v1/auto-config.
 *
 * The capability is checked by the permission callback and the cookie nonce by WordPress itself. The work is left to
 * Actions, whose answer is the body of every response, success or not, so a screen reads the same fields each time.
 * The log is the exception: it is opened in a browser tab, so it is served as plain text.
 */
class Rest extends WP_REST_Controller {
	const ROUTE_NAMESPACE = 'wp-rocket/v1';
	const ROUTE_BASE      = 'auto-config';

	/**
	 * HTTP status of a failure, by the code of the answer. A code that is not listed is an unexpected failure.
	 */
	const FAILURE_STATUS = [
		'invalid_options'             => 400,
		'invalid'                     => 400,
		'wap_client_consent_required' => 400,
		'unauthorized'                => 502,
		'no_job'                      => 404,
		'not_saveable'                => 409,
		'not_found'                   => 404,
		'active'                      => 409,
		'busy'                        => 409,
		'site_busy'                   => 409,
		'conflict'                    => 409,
		'not_started'                 => 409,
		'not_running'                 => 409,
		'cancel_late'                 => 409,
		'restore_failed'              => 409,
		'save_failed'                 => 503,
		'finished'                    => 409,
		'too_large'                   => 502,
		'invalid_response'            => 502,
		'untracked'                   => 502,
		'error'                       => 502,
		'refused'                     => 503,
		'unavailable'                 => 503,
		'snapshot_failed'             => 503,
		'start_lost'                  => 409,
		'start_expired'               => 409,
		'timeout'                     => 504,
	];

	/**
	 * Headers of the plain text log answer.
	 *
	 * @var string[]
	 */
	const TEXT_HEADERS = [
		'Content-Type: text/plain; charset=utf-8',
		'X-Content-Type-Options: nosniff',
		'Cache-Control: no-store',
	];

	/**
	 * Actions.
	 *
	 * @var Actions
	 */
	private $actions;

	/**
	 * Log action.
	 *
	 * @var LogAction
	 */
	private $log;

	/**
	 * Save action.
	 *
	 * @var SaveAction
	 */
	private $save_action;

	/**
	 * Response of the log being served, so only that one is sent as plain text.
	 *
	 * @var WP_REST_Response|null
	 */
	private $log_response;

	/**
	 * Constructor.
	 *
	 * @param Actions    $actions     Actions.
	 * @param LogAction  $log         Log action.
	 * @param SaveAction $save_action Save action.
	 */
	public function __construct( Actions $actions, LogAction $log, SaveAction $save_action ) {
		$this->actions     = $actions;
		$this->log         = $log;
		$this->save_action = $save_action;
	}

	/**
	 * Registers the REST routes.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		$job = '(?:/(?P<job_id>' . JobStore::JOB_ID_REGEX . '))?';

		register_rest_route(
			self::ROUTE_NAMESPACE,
			self::ROUTE_BASE . '/consent',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'consent' ],
				'permission_callback' => [ $this, 'check_permission' ],
				'args'                => [
					'consent' => [
						'required'          => true,
						'validate_callback' => [ $this, 'is_scalar_value' ],
						'sanitize_callback' => [ $this, 'sanitize_boolean' ],
					],
				],
			]
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			self::ROUTE_BASE . '/jobs',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'start' ],
				'permission_callback' => [ $this, 'check_permission' ],
				'args'                => [
					// Accepted and ignored: the plugin chooses the options and the pages, and older scripts still send these fields.
					'options' => $this->text_arg(),
					'pages'   => $this->text_arg(),
				],
			]
		);

		// The job id is optional: without it the active job is meant. An id of another shape matches no route (404).
		register_rest_route(
			self::ROUTE_NAMESPACE,
			self::ROUTE_BASE . '/jobs' . $job,
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'status' ],
				'permission_callback' => [ $this, 'check_permission' ],
			]
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			self::ROUTE_BASE . '/jobs' . $job . '/cancel',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'cancel' ],
				'permission_callback' => [ $this, 'check_permission' ],
			]
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			self::ROUTE_BASE . '/jobs/(?P<job_id>' . JobStore::JOB_ID_REGEX . ')/save',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'save' ],
				'permission_callback' => [ $this, 'check_permission' ],
				'args'                => [
					'rejected' => [
						'required'          => false,
						'default'           => [],
						'validate_callback' => [ $this, 'is_text_list' ],
						'sanitize_callback' => [ $this, 'sanitize_key_list' ],
					],
				],
			]
		);

		register_rest_route(
			self::ROUTE_NAMESPACE,
			self::ROUTE_BASE . '/jobs/(?P<job_id>' . JobStore::JOB_ID_REGEX . ')/log',
			[
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => [ $this, 'log' ],
				'permission_callback' => [ $this, 'check_permission' ],
				'args'                => [
					'format' => [
						'type'    => 'string',
						'enum'    => [ 'json', LogAction::FORMAT_TEXT ],
						'default' => 'json',
					],
				],
			]
		);
	}

	/**
	 * Checks that the current user can manage the plugin.
	 *
	 * @return bool
	 */
	public function check_permission(): bool {
		return current_user_can( 'rocket_manage_options' );
	}

	/**
	 * Saves or withdraws the consent of the current user.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response
	 */
	public function consent( WP_REST_Request $request ): WP_REST_Response {
		return $this->respond( $this->actions->consent( get_current_user_id(), (bool) $request->get_param( 'consent' ) ), 200 );
	}

	/**
	 * Starts a test. A success answers 201 (no Location header, the job is read back through the status route).
	 *
	 * The request is not read: the plugin chooses the options and the pages.
	 *
	 * @return WP_REST_Response
	 */
	public function start(): WP_REST_Response {
		return $this->respond(
			$this->actions->start(
				get_current_user_id(),
				(string) wp_get_current_user()->user_login
			),
			201
		);
	}

	/**
	 * Gets the status of a job.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response
	 */
	public function status( WP_REST_Request $request ): WP_REST_Response {
		return $this->respond( $this->actions->status( $this->text( $request->get_param( 'job_id' ) ) ), 200 );
	}

	/**
	 * Cancels a job.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response
	 */
	public function cancel( WP_REST_Request $request ): WP_REST_Response {
		return $this->respond( $this->actions->cancel( $this->text( $request->get_param( 'job_id' ) ) ), 200 );
	}

	/**
	 * Saves the test: switches off the settings the customer unticked.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response
	 */
	public function save( WP_REST_Request $request ): WP_REST_Response {
		$rejected = $request->get_param( 'rejected' );

		return $this->respond(
			$this->save_action->save( $this->text( $request->get_param( 'job_id' ) ), is_array( $rejected ) ? $rejected : [] ),
			200
		);
	}

	/**
	 * Gets the log of a job. The body is the plain text, which serve_text() sends as such.
	 *
	 * Without `format` (or with `json`) the log is the job read from the service as JSON text; `text` is the readable log.
	 *
	 * The _fields argument of core is dropped: its filter reads the data as an array, and the data is a text.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @return WP_REST_Response
	 */
	public function log( WP_REST_Request $request ): WP_REST_Response {
		$answer = $this->log->build(
			$this->text( $request->get_param( 'job_id' ) ),
			LogAction::FORMAT_TEXT === $request->get_param( 'format' ) ? LogAction::FORMAT_TEXT : 'json'
		);

		unset( $request['_fields'] );

		$this->log_response = new WP_REST_Response( $answer['body'], $answer['status'] );

		return $this->log_response;
	}

	/**
	 * Filters rest_pre_serve_request: prints the log as plain text instead of JSON.
	 *
	 * Only the response of the log is served here, once: the reference to it is dropped so another request of the same
	 * process (a batch, a later dispatch) is left to core.
	 *
	 * When the plain text headers cannot be sent (output already started), the page stays HTML: the text is escaped so
	 * the service text is never an HTML context.
	 *
	 * @param bool             $served  Whether the request was already served.
	 * @param WP_REST_Response $result  Response being served.
	 * @param WP_REST_Request  $request Request.
	 *
	 * @return bool
	 */
	public function serve_text( $served, $result, $request ) {
		if ( $result !== $this->log_response ) {
			return $served;
		}

		$this->log_response = null;

		// A HEAD request gets the same headers as the GET, and no body.
		$text_headers = $this->send_text_headers();

		if ( 'HEAD' === $request->get_method() ) {
			return true;
		}

		$body = (string) $result->get_data();

		echo $text_headers ? $body : esc_html( $body ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text with its headers, or escaped.

		return true;
	}

	/**
	 * Sends the plain text headers.
	 *
	 * @return bool False when the headers were already sent and nothing could be set.
	 */
	protected function send_text_headers(): bool {
		if ( headers_sent() ) {
			return false;
		}

		foreach ( self::TEXT_HEADERS as $header ) {
			header( $header );
		}

		return true;
	}

	/**
	 * Tells if a value is a boolean, a number or a string, what a form or a JSON body gives for a tick box.
	 *
	 * @param mixed $value Value.
	 *
	 * @return bool
	 */
	public function is_scalar_value( $value ): bool {
		return is_scalar( $value );
	}

	/**
	 * Turns a tick box value into a boolean.
	 *
	 * @param mixed $value Value.
	 *
	 * @return bool
	 */
	public function sanitize_boolean( $value ): bool {
		return filter_var( $value, FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * Tells if a value is a list of texts.
	 *
	 * @param mixed $value Value.
	 *
	 * @return bool
	 */
	public function is_text_list( $value ): bool {
		return is_array( $value ) && [] === array_filter( $value, fn( $item ) => ! is_string( $item ) );
	}

	/**
	 * Cleans a list of option names.
	 *
	 * @param mixed $value Value.
	 *
	 * @return string[]
	 */
	public function sanitize_key_list( $value ): array {
		return is_array( $value ) ? array_values( array_unique( array_filter( array_map( 'sanitize_key', array_filter( $value, 'is_string' ) ) ) ) ) : [];
	}

	/**
	 * Tells if a value is a text.
	 *
	 * @param mixed $value Value.
	 *
	 * @return bool
	 */
	public function is_text( $value ): bool {
		return is_string( $value );
	}

	/**
	 * Cleans a text. Invalid UTF-8 is dropped and the end is trimmed, nothing else is changed, so an option name stays
	 * as typed, an encoded address stays valid and the line numbers of the messages stay right. The text is never
	 * printed as HTML here, and the parser checks the structure.
	 *
	 * @param mixed $value Value.
	 *
	 * @return string
	 */
	public function sanitize_text( $value ): string {
		return is_string( $value ) ? rtrim( wp_check_invalid_utf8( $value ) ) : '';
	}

	/**
	 * Gets the definition of an optional text argument.
	 *
	 * @return array
	 */
	private function text_arg(): array {
		return [
			'required'          => false,
			'default'           => '',
			'validate_callback' => [ $this, 'is_text' ],
			'sanitize_callback' => [ $this, 'sanitize_text' ],
		];
	}

	/**
	 * Gets a text parameter, empty when it is missing.
	 *
	 * @param mixed $value Value of the parameter.
	 *
	 * @return string
	 */
	private function text( $value ): string {
		return is_string( $value ) ? $value : '';
	}

	/**
	 * Builds the response of an answer of Actions. The job rows of the answer carry the display fields of the screen.
	 *
	 * @param array $answer         Answer of Actions.
	 * @param int   $success_status HTTP status when the action worked.
	 *
	 * @return WP_REST_Response
	 */
	private function respond( array $answer, int $success_status ): WP_REST_Response {
		$answer = $this->with_display_fields( $answer );

		if ( $answer['success'] ) {
			return new WP_REST_Response( $answer, $success_status );
		}

		return new WP_REST_Response( $answer, $this->failure_status( (string) ( $answer['code'] ?? '' ) ) );
	}

	/**
	 * Gives the HTTP status of a failure. A token error (from the library, wap_*, or from Token, auto_config_*) means
	 * nothing reached the service, as a refused call: 503. Any other code that is not listed is unexpected: 500.
	 *
	 * @param string $code Code of the answer.
	 *
	 * @return int
	 */
	private function failure_status( string $code ): int {
		if ( isset( self::FAILURE_STATUS[ $code ] ) ) {
			return self::FAILURE_STATUS[ $code ];
		}

		return 0 === strpos( $code, 'wap_' ) || 0 === strpos( $code, 'auto_config_' ) ? 503 : 500;
	}

	/**
	 * Adds the display fields (log address, start time, labels) to the job rows of an answer.
	 *
	 * @param array $answer Answer of Actions.
	 *
	 * @return array
	 */
	private function with_display_fields( array $answer ): array {
		if ( isset( $answer['job'] ) && is_array( $answer['job'] ) ) {
			$answer['job'] = JobPresenter::present( $answer['job'] );
		}

		if ( isset( $answer['jobs'] ) && is_array( $answer['jobs'] ) ) {
			$answer['jobs'] = JobPresenter::present_all( $answer['jobs'] );
		}

		return $answer;
	}
}
