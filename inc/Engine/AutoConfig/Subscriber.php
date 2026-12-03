<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Event_Management\Subscriber_Interface;

/**
 * Admin-only entry points of the test: four admin-ajax actions and the clean-up when the settings page opens.
 *
 * Each action checks the nonce, then the capability, and leaves the work to Actions.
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
			'wp_ajax_rocket_auto_config_consent' => 'ajax_consent',
			'wp_ajax_rocket_auto_config_start'   => 'ajax_start',
			'wp_ajax_rocket_auto_config_status'  => 'ajax_status',
			'wp_ajax_rocket_auto_config_cancel'  => 'ajax_cancel',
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
