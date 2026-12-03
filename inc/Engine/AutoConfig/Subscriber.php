<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Event_Management\Subscriber_Interface;

/**
 * Admin-only entry points of the test: five admin-ajax actions and the clean-up when the settings page opens.
 *
 * Each action checks the nonce, then the capability, and leaves the work to Actions.
 */
class Subscriber implements Subscriber_Interface {
	/**
	 * Headers of the plain text log answer.
	 *
	 * @var string[]
	 */
	const TEXT_HEADERS = [
		'Content-Type: text/plain; charset=utf-8',
		'X-Content-Type-Options: nosniff',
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
	 * Constructor.
	 *
	 * @param Actions   $actions Actions.
	 * @param LogAction $log     Log action.
	 */
	public function __construct( Actions $actions, LogAction $log ) {
		$this->actions = $actions;
		$this->log     = $log;
	}

	/**
	 * Returns an array of events that this subscriber wants to listen to.
	 *
	 * @return array
	 */
	public static function get_subscribed_events() {
		return [
			'wp_ajax_rocket_auto_config_consent' => 'ajax_consent',
			'wp_ajax_rocket_auto_config_start'   => 'ajax_start',
			'wp_ajax_rocket_auto_config_status'  => 'ajax_status',
			'wp_ajax_rocket_auto_config_cancel'  => 'ajax_cancel',
			'wp_ajax_rocket_auto_config_log'     => 'ajax_log',
			'load-settings_page_wprocket'        => 'maybe_abandon_stale',
		];
	}

	/**
	 * Saves or withdraws the consent of the current user.
	 *
	 * @return void
	 */
	public function ajax_consent(): void {
		$this->authorize();

		$this->send( $this->actions->consent( get_current_user_id(), filter_var( $this->field( 'consent' ), FILTER_VALIDATE_BOOLEAN ) ) );
	}

	/**
	 * Starts a test.
	 *
	 * @return void
	 */
	public function ajax_start(): void {
		$this->authorize();

		$this->send(
			$this->actions->start(
				get_current_user_id(),
				(string) wp_get_current_user()->user_login,
				$this->field( 'options' ),
				$this->field( 'pages' )
			)
		);
	}

	/**
	 * Gets the status of a job.
	 *
	 * @return void
	 */
	public function ajax_status(): void {
		$this->authorize();

		$this->send( $this->actions->status( $this->field( 'job_id' ) ) );
	}

	/**
	 * Cancels a job.
	 *
	 * @return void
	 */
	public function ajax_cancel(): void {
		$this->authorize();

		$this->send( $this->actions->cancel( $this->field( 'job_id' ) ) );
	}

	/**
	 * Shows the log of a job as plain text in the tab opened from the dashboard (GET).
	 *
	 * It has its own nonce action, checked without dying, so a link that expired gets a readable text and not a bare -1.
	 *
	 * @return void
	 */
	public function ajax_log(): void {
		if ( ! current_user_can( 'rocket_manage_options' ) ) {
			$this->send_text( $this->log->forbidden() );
			return;
		}

		if ( ! check_ajax_referer( JobPresenter::LOG_ACTION, '_ajax_nonce', false ) ) {
			$this->send_text( $this->log->expired() );
			return;
		}

		// The nonce was checked just above. The id is checked against a strict pattern and a kept job before use.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$job_id = isset( $_GET['job'] ) && is_string( $_GET['job'] ) ? wp_unslash( $_GET['job'] ) : '';

		$this->send_text( $this->log->build( $job_id ) );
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

	/**
	 * Checks the nonce, then the capability. Both end the request when they fail: the nonce check dies, and the
	 * capability answer is a 403 that ends the request.
	 *
	 * @return void
	 */
	private function authorize(): void {
		check_ajax_referer( 'rocket-ajax' );

		if ( current_user_can( 'rocket_manage_options' ) ) {
			return;
		}

		wp_send_json_error(
			[
				'code'    => 'forbidden',
				'message' => __( 'You are not allowed to do this.', 'rocket' ),
			],
			403
		);
	}

	/**
	 * Reads a posted text. Invalid UTF-8 is dropped and nothing else is changed, so an option name stays as typed, an
	 * encoded address stays valid and the line numbers of the messages stay right (wp_strip_all_tags() would also
	 * trim the start). The text is never printed as HTML here, and the parser checks the structure.
	 *
	 * @param string $name Field name.
	 *
	 * @return string
	 */
	private function field( string $name ): string {
		// The nonce was checked in authorize(). The value is unslashed and stripped of markup just below.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$value = isset( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : '';

		return is_string( $value ) ? rtrim( wp_check_invalid_utf8( $value ) ) : '';
	}

	/**
	 * Sends a plain text answer and ends the request. wp_die() adds no trailing 0, and the status is its response code.
	 *
	 * When the plain text headers cannot be sent (output already started), the page stays HTML: the text is escaped so
	 * the service text is never an HTML context.
	 *
	 * @param array{status: int, body: string} $answer Status and text.
	 *
	 * @return void
	 */
	private function send_text( array $answer ): void {
		$body = $this->send_text_headers() ? $answer['body'] : esc_html( $answer['body'] );

		wp_die( $body, '', [ 'response' => $answer['status'] ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text with its headers, or escaped.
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
	 * Sends the answer of an action.
	 *
	 * @param array $response Answer of Actions.
	 *
	 * @return void
	 */
	private function send( array $response ): void {
		$response = $this->with_display_fields( $response );

		if ( $response['success'] ) {
			wp_send_json_success( $response );
		} else {
			wp_send_json_error( $response );
		}
	}

	/**
	 * Adds the display fields (log address, start time, labels) to the job rows of an answer.
	 *
	 * @param array $response Answer of Actions.
	 *
	 * @return array
	 */
	private function with_display_fields( array $response ): array {
		if ( isset( $response['job'] ) && is_array( $response['job'] ) ) {
			$response['job'] = JobPresenter::present( $response['job'] );
		}

		if ( isset( $response['jobs'] ) && is_array( $response['jobs'] ) ) {
			$response['jobs'] = JobPresenter::present_all( $response['jobs'] );
		}

		return $response;
	}
}
