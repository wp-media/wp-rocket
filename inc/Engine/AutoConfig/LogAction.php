<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Admin\Options_Data;

/**
 * Builds the plain text of the log of a job, with the license key removed: by default the job read live from the
 * service and shown as pretty JSON, and on demand (format `text`) the readable log of the service with the options
 * named as on the settings page.
 *
 * Nothing is stored. Any user who may manage WP Rocket reads the log of any job of the site: jobs belong to the site.
 */
class LogAction {
	/**
	 * Format of the readable log.
	 *
	 * @var string
	 */
	const FORMAT_TEXT = 'text';

	/**
	 * Job store.
	 *
	 * @var JobStore
	 */
	private $store;

	/**
	 * Service client.
	 *
	 * @var Client
	 */
	private $client;

	/**
	 * Options.
	 *
	 * @var Options_Data
	 */
	private $options;

	/**
	 * Sign-in token source.
	 *
	 * @var Token
	 */
	private $token;

	/**
	 * Constructor.
	 *
	 * @param JobStore     $store   Job store.
	 * @param Client       $client  Service client.
	 * @param Options_Data $options Options.
	 * @param Token        $token   Sign-in token source.
	 */
	public function __construct( JobStore $store, Client $client, Options_Data $options, Token $token ) {
		$this->store   = $store;
		$this->client  = $client;
		$this->options = $options;
		$this->token   = $token;
	}

	/**
	 * Builds the answer for a job.
	 *
	 * @param string $job_id Job id from the address.
	 * @param string $format `text` for the readable log, anything else for the job as JSON.
	 *
	 * @return array{status: int, body: string} HTTP status and plain text.
	 */
	public function build( string $job_id, string $format = 'json' ): array {
		// The id pattern ends with $, which also accepts a trailing newline: an id must be strictly the pattern.
		if ( ! JobStore::is_valid_id( $job_id ) || trim( $job_id ) !== $job_id ) {
			return $this->text( 400, __( 'This is not a valid job id.', 'rocket' ) );
		}

		$job = $this->store->get( $job_id );

		if ( null === $job ) {
			return $this->text( 404, __( 'This job is not in the list of this site.', 'rocket' ) );
		}

		$token = $this->token->for_read( get_current_user_id() );

		// No token (no consent, no license, wp-rocket.me refused or unreachable): nothing was sent to the service.
		if ( is_wp_error( $token ) ) {
			return $this->text( 400, $this->clean( (string) $token->get_error_message() ) );
		}

		if ( self::FORMAT_TEXT === $format ) {
			$result = $this->client->log( (string) ( $job['service_url'] ?? '' ), $job_id, $token );

			if ( $result->is_ok() ) {
				return $this->text( 200, OptionLabels::translate_log( (string) $this->clean( (string) ( $result->data()['text'] ?? '' ) ) ) );
			}

			return $this->failure( $result, true );
		}

		$result = $this->client->job( (string) ( $job['service_url'] ?? '' ), $job_id, $token );

		if ( $result->is_ok() ) {
			return $this->text( 200, $this->describe( $job ) . "\n\n" . $this->encode( $result->data() ) );
		}

		return $this->failure( $result, false );
	}

	/**
	 * Builds the answer for a call that failed.
	 *
	 * @param ClientResult $result    Result of the call.
	 * @param bool         $text_mode True for the readable log.
	 *
	 * @return array{status: int, body: string}
	 */
	private function failure( ClientResult $result, bool $text_mode ): array {
		switch ( $result->kind() ) {
			case ClientResult::TOO_LARGE:
				return $this->text( 413, __( 'The log is too large to show here; read it with the API.', 'rocket' ) );
			case ClientResult::NOT_FOUND:
				// A service older than the readable log answers 404 to its route too: the message covers both causes.
				if ( $text_mode ) {
					return $this->text( 404, __( 'This log is not available: the job is no longer on the service, or the service does not support readable logs yet.', 'rocket' ) );
				}

				return $this->text( 404, __( 'The service does not have this job, or it belongs to another license or site (404).', 'rocket' ) );
			case ClientResult::INVALID:
				if ( $text_mode ) {
					return $this->text( 502, __( 'The service could not give the log in this format.', 'rocket' ) );
				}

				return $this->text( 502, $this->clean( $result->message() ) );
			case ClientResult::TIMEOUT:
				return $this->text( 504, $this->clean( $result->message() ) );
			case ClientResult::ERROR:
				// No HTTP status means the call failed before any answer: its message carries the host and port, which stay off the page.
				if ( 0 === $result->http_status() ) {
					return $this->text( 502, __( 'The service could not be reached.', 'rocket' ) );
				}

				return $this->text( 502, $this->clean( $result->message() ) );
			default:
				// Refused (no call was sent) or any other failure: the client already made the message plain and free of secrets.
				return $this->text( 502, $this->clean( $result->message() ) );
		}
	}

	/**
	 * Describes the kept job in a few lines.
	 *
	 * @param array $job Kept job.
	 *
	 * @return string
	 */
	private function describe( array $job ): string {
		return implode(
			"\n",
			[
				'Job: ' . (string) ( $job['id'] ?? '' ),
				'Started: ' . ( empty( $job['started'] ) ? '-' : wp_date( 'Y-m-d H:i:s T', (int) $job['started'] ) ),
				'State: ' . JobPresenter::state_label( (string) ( $job['state'] ?? '' ) ),
			]
		);
	}

	/**
	 * Scrubs the decoded answer, then encodes it for reading.
	 *
	 * @param array $data Decoded answer of the service.
	 *
	 * @return string
	 */
	private function encode( array $data ): string {
		$encoded = wp_json_encode( $this->clean( $data ), JSON_PRETTY_PRINT );

		return false === $encoded ? __( 'The answer of the service could not be shown.', 'rocket' ) : $encoded;
	}

	/**
	 * Removes the license key from a decoded value or a text.
	 *
	 * @param mixed $value Decoded value or text.
	 *
	 * @return mixed
	 */
	private function clean( $value ) {
		return LogScrubber::scrub( $value, trim( (string) $this->options->get( 'consumer_key', '' ) ) );
	}

	/**
	 * Builds an answer.
	 *
	 * @param int    $status HTTP status.
	 * @param string $body   Plain text.
	 *
	 * @return array{status: int, body: string}
	 */
	private function text( int $status, string $body ): array {
		return [
			'status' => $status,
			'body'   => $body,
		];
	}
}
