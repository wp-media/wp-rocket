<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Client of the AI configurator service: start, status, cancel, the live job read and the readable log.
 *
 * Every call carries an ai-config token from wp-rocket.me (see Token) as a Bearer token, and only to the configured
 * host. No password, license key or license email is sent: the token carries the sealed password and the identities.
 */
class Client {
	/**
	 * Timeout of the start, status and cancel calls, in seconds.
	 *
	 * @var int
	 */
	const TIMEOUT = 30;

	/**
	 * Timeout of the job read for the log, in seconds. Chosen without real data yet: revisit once real jobs have run.
	 *
	 * @var int
	 */
	const JOB_TIMEOUT = 10;

	/**
	 * Size limit of the job read for the log, in bytes. Chosen without real data yet: revisit once real jobs have run.
	 *
	 * @var int
	 */
	const JOB_LIMIT = 2097152;

	/**
	 * Size limit of the status call, in bytes. Chosen without real data yet: revisit once real jobs have run.
	 *
	 * @var int
	 */
	const STATUS_LIMIT = 8388608;

	/**
	 * Size limit of the start and cancel answers, in bytes.
	 *
	 * @var int
	 */
	const SMALL_LIMIT = 1048576;

	/**
	 * Config.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * Constructor.
	 *
	 * @param Config $config Config.
	 */
	public function __construct( Config $config ) {
		$this->config = $config;
	}

	/**
	 * Starts a job on the configured service.
	 *
	 * @param string   $user_login Login of the WordPress user the service will use. Must be the user the token was made for.
	 * @param string   $token      Token from Token::for_start(): it carries that user's sealed Application Password. Never stored or returned.
	 * @param array    $targets    Pages to test, each one `array{id: string, url: string}`. Not checked again here: they must come from `TargetSelector::select()`, which validates them. Empty: the homepage only.
	 * @param string[] $options    Option names to configure. Empty: the service configures everything.
	 * @param array    $context    Context of the test (who started it, versions, plugins), already clean. Empty: none is sent.
	 *
	 * @return ClientResult
	 */
	public function start( string $user_login, string $token, array $targets = [], array $options = [], array $context = [] ): ClientResult {
		$service_url = $this->config->get_url();

		if ( '' === $service_url ) {
			return $this->refused( __( 'The service address is not configured.', 'rocket' ) );
		}

		if ( '' === $token ) {
			return $this->refused( __( 'There is no sign-in token to send.', 'rocket' ) );
		}

		if ( [] === $targets ) {
			$targets = [
				[
					'id'  => 'home',
					'url' => trailingslashit( home_url() ),
				],
			];
		}

		$body = [
			'siteUrl'    => home_url(),
			'wpUsername' => $user_login,
			'targets'    => array_values( $targets ),
		];

		if ( [] !== $options ) {
			$body['options'] = array_values( $options );
		}

		if ( [] !== $context ) {
			$body['context'] = $context;
		}

		return $this->call(
			'POST',
			rtrim( $service_url, '/' ) . '/jobs',
			'start',
			[ $token ],
			[
				'body'    => wp_json_encode( $body ),
				'headers' => [
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $token,
				],
			]
		);
	}

	/**
	 * Gets the status of a job. The answer carries only parsed fields.
	 *
	 * @param string $service_url Service address saved with the job.
	 * @param string $job_id      Job id.
	 * @param string $token       Token from Token::for_read().
	 *
	 * @return ClientResult
	 */
	public function status( string $service_url, string $job_id, string $token ): ClientResult {
		return $this->owned_call( 'GET', $service_url, $job_id, '', 'status', $token );
	}

	/**
	 * Asks the service to cancel a job.
	 *
	 * @param string $service_url Service address saved with the job.
	 * @param string $job_id      Job id.
	 * @param string $token       Token from Token::for_read().
	 *
	 * @return ClientResult
	 */
	public function cancel( string $service_url, string $job_id, string $token ): ClientResult {
		return $this->owned_call( 'POST', $service_url, $job_id, '/cancel', 'cancel', $token );
	}

	/**
	 * Reads a job's full answer for the log, with a smaller size limit and a shorter timeout than status().
	 *
	 * @param string $service_url Service address saved with the job.
	 * @param string $job_id      Job id.
	 * @param string $token       Token from Token::for_read().
	 *
	 * @return ClientResult The decoded answer is in data(). It is not redacted: callers must not store or log it.
	 */
	public function job( string $service_url, string $job_id, string $token ): ClientResult {
		return $this->owned_call( 'GET', $service_url, $job_id, '', 'job', $token );
	}

	/**
	 * Reads the readable log of a job: plain text built by the service, with the same limit and timeout as job().
	 *
	 * @param string $service_url Service address saved with the job.
	 * @param string $job_id      Job id.
	 * @param string $token       Token from Token::for_read().
	 *
	 * @return ClientResult The text is in data()['text']. It is not redacted: callers must not store or log it.
	 */
	public function log( string $service_url, string $job_id, string $token ): ClientResult {
		return $this->owned_call( 'GET', $service_url, $job_id, '/log?format=text', 'log', $token );
	}

	/**
	 * Makes a call about a job: the saved address must match the configured one, so the token only goes to that host.
	 *
	 * @param string $method      HTTP method.
	 * @param string $service_url Service address saved with the job.
	 * @param string $job_id      Job id.
	 * @param string $suffix      Path after the job id.
	 * @param string $action      status, cancel, job or log.
	 * @param string $token       Token.
	 *
	 * @return ClientResult
	 */
	private function owned_call( string $method, string $service_url, string $job_id, string $suffix, string $action, string $token ): ClientResult {
		if ( '' === $job_id ) {
			return $this->refused( __( 'There is no job to ask about.', 'rocket' ) );
		}

		if ( ! $this->is_configured_service( $service_url ) ) {
			return $this->refused( __( 'The service address saved with this job no longer matches the configured one, so nothing was sent.', 'rocket' ) );
		}

		if ( '' === $token ) {
			return $this->refused( __( 'There is no sign-in token to send.', 'rocket' ) );
		}

		$args = [
			'headers' => [ 'Authorization' => 'Bearer ' . $token ],
		];

		if ( 'log' === $action ) {
			$args['headers']['Accept'] = 'text/plain';
		}

		if ( 'POST' === $method ) {
			// WordPress sends a POST without a body as a form: the service only reads JSON and answers 415 to anything else.
			$args['body']                    = '{}';
			$args['headers']['Content-Type'] = 'application/json';
		}

		return $this->call(
			$method,
			// The configured address, not the saved one: only its scheme, host and port were compared.
			rtrim( $this->config->get_url(), '/' ) . '/jobs/' . rawurlencode( $job_id ) . $suffix,
			$action,
			[ $token ],
			$args
		);
	}

	/**
	 * Sends the request and turns the answer into a result.
	 *
	 * @param string $method  HTTP method.
	 * @param string $url     Full URL.
	 * @param string $action  start, status, cancel, job or log.
	 * @param array  $secrets Values that must never appear in a message.
	 * @param array  $args    Extra request arguments (body, headers).
	 *
	 * @return ClientResult
	 */
	private function call( string $method, string $url, string $action, array $secrets, array $args ): ClientResult {
		$limit = self::SMALL_LIMIT;

		if ( 'status' === $action ) {
			$limit = self::STATUS_LIMIT;
		} elseif ( in_array( $action, [ 'job', 'log' ], true ) ) {
			$limit = self::JOB_LIMIT;
		}

		$args = array_merge(
			$args,
			[
				'timeout'             => in_array( $action, [ 'job', 'log' ], true ) ? self::JOB_TIMEOUT : self::TIMEOUT,
				'redirection'         => 0,
				'limit_response_size' => $limit,
			]
		);

		$args['headers'] = array_merge(
			[
				'Accept'              => 'application/json',
				'X-WP-Rocket-Version' => (string) rocket_get_constant( 'WP_ROCKET_VERSION', '' ),
			],
			$args['headers'] ?? []
		);

		add_filter( 'http_request_host_is_external', [ $this->config, 'allow_host' ], 10, 2 );
		add_filter( 'http_allowed_safe_ports', [ $this->config, 'allow_port' ] );

		try {
			$response = 'POST' === $method ? wp_safe_remote_post( $url, $args ) : wp_safe_remote_get( $url, $args );
		} finally {
			remove_filter( 'http_request_host_is_external', [ $this->config, 'allow_host' ], 10 );
			remove_filter( 'http_allowed_safe_ports', [ $this->config, 'allow_port' ] );
		}

		return $this->read( $response, $action, $limit, $secrets );
	}

	/**
	 * Turns a response into a result.
	 *
	 * @param mixed  $response HTTP response or WP_Error.
	 * @param string $action   start, status, cancel, job or log.
	 * @param int    $limit    Size limit of the call.
	 * @param array  $secrets  Values to remove from messages.
	 *
	 * @return ClientResult
	 */
	private function read( $response, string $action, int $limit, array $secrets ): ClientResult {
		if ( is_wp_error( $response ) ) {
			$error = (string) $response->get_error_message();

			// A timeout (cURL 28), a failed send (55), a failed read (56), an empty reply (52) or a partial answer (18) all happen after the request may have been
			// received: the service may have acted, so the outcome is unknown and must not be treated as a refusal.
			if ( 1 === preg_match( '/timed out|cURL error (18|28|52|55|56)\b/i', $error ) ) {
				return new ClientResult(
					ClientResult::TIMEOUT,
					[ 'message' => __( 'The service did not answer in time or the connection dropped. The outcome is unknown.', 'rocket' ) ]
				);
			}

			return new ClientResult(
				ClientResult::ERROR,
				[
					'message' => sprintf(
						// translators: %s = error text.
						__( 'The service could not be reached: %s', 'rocket' ),
						$this->clean( $error, $secrets )
					),
				]
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );

		if ( strlen( $body ) >= $limit ) {
			return new ClientResult(
				ClientResult::TOO_LARGE,
				[
					'http_status' => $code,
					'message'     => __( 'The answer of the service is too large to read here.', 'rocket' ),
				]
			);
		}

		$decoded = json_decode( $body, true );
		$decoded = is_array( $decoded ) ? $decoded : null;
		$detail  = null !== $decoded && isset( $decoded['message'] ) && is_scalar( $decoded['message'] )
			? $this->clean( (string) $decoded['message'], $secrets )
			: '';

		$expected = [
			'start'  => 201,
			'status' => 200,
			'job'    => 200,
			'log'    => 200,
			'cancel' => 202,
		];

		// A 200 to a start means the same token already started a job (a retry after a timeout): that job is returned.
		if ( $expected[ $action ] === $code || ( 'start' === $action && 200 === $code ) ) {
			if ( 'log' === $action ) {
				$content_type = wp_remote_retrieve_header( $response, 'content-type' );

				return $this->read_log( $code, $body, is_array( $content_type ) ? (string) reset( $content_type ) : (string) $content_type );
			}

			return $this->read_success( $action, $code, $decoded );
		}

		return $this->read_failure( $action, $code, $decoded, $detail, $response );
	}

	/**
	 * Turns the answer of the log call into a result: the text, only when the service says it is plain text.
	 *
	 * A page of another type (an error page of a proxy) must never be shown as the log.
	 *
	 * @param int    $code         HTTP status.
	 * @param string $body         Body.
	 * @param string $content_type Content-Type header.
	 *
	 * @return ClientResult
	 */
	private function read_log( int $code, string $body, string $content_type ): ClientResult {
		if ( 0 !== stripos( ltrim( $content_type ), 'text/plain' ) || '' === trim( $body ) ) {
			return $this->invalid_response( $code );
		}

		return new ClientResult(
			ClientResult::OK,
			[
				'http_status' => $code,
				'data'        => [ 'text' => $body ],
			]
		);
	}

	/**
	 * Turns an expected answer into a result.
	 *
	 * @param string     $action  start, status, cancel or job.
	 * @param int        $code    HTTP status.
	 * @param array|null $decoded Decoded body.
	 *
	 * @return ClientResult
	 */
	private function read_success( string $action, int $code, $decoded ): ClientResult {
		if ( 'cancel' === $action ) {
			return new ClientResult( ClientResult::OK, [ 'http_status' => $code ] );
		}

		if ( null === $decoded ) {
			return $this->invalid_response( $code );
		}

		if ( 'start' === $action ) {
			$job_id = isset( $decoded['jobId'] ) && is_string( $decoded['jobId'] ) ? $decoded['jobId'] : '';

			if ( '' === $job_id ) {
				return $this->invalid_response( $code );
			}

			return new ClientResult(
				ClientResult::OK,
				[
					'http_status' => $code,
					'job_id'      => $job_id,
				]
			);
		}

		if ( 'job' === $action ) {
			return new ClientResult(
				ClientResult::OK,
				[
					'http_status' => $code,
					'data'        => $decoded,
				]
			);
		}

		if ( ! isset( $decoded['state'] ) || ! is_string( $decoded['state'] ) ) {
			return $this->invalid_response( $code );
		}

		return new ClientResult(
			ClientResult::OK,
			[
				'http_status' => $code,
				'data'        => $this->parse_status( $decoded ),
			]
		);
	}

	/**
	 * Turns a failure answer into a result.
	 *
	 * @param string     $action   start, status, cancel, job or log.
	 * @param int        $code     HTTP status.
	 * @param array|null $decoded  Decoded body.
	 * @param string     $detail   Cleaned message of the service.
	 * @param array      $response HTTP response.
	 *
	 * @return ClientResult
	 */
	private function read_failure( string $action, int $code, $decoded, string $detail, $response ): ClientResult {
		$suffix = '' === $detail ? '' : ' ' . $detail;

		switch ( $code ) {
			case 400:
				return new ClientResult(
					ClientResult::INVALID,
					[
						'http_status' => $code,
						'options'     => $this->parse_options( $decoded ),
						'data'        => [ 'error_fields' => $this->parse_error_fields( $decoded ) ],
						'message'     => __( 'The service refused the request (400).', 'rocket' ) . $suffix,
					]
				);
			case 401:
				return new ClientResult(
					ClientResult::UNAUTHORIZED,
					[
						'http_status' => $code,
						'message'     => __( 'The service refused the sign-in token (401). Try again; if it keeps happening, the site and wp-rocket.me may disagree on the time, or the service may not trust this token issuer.', 'rocket' ),
					]
				);
			case 404:
				return new ClientResult(
					ClientResult::NOT_FOUND,
					[
						'http_status' => $code,
						'message'     => __( 'The service does not have this job, or it belongs to another license or site (404).', 'rocket' ),
					]
				);
			case 409:
				if ( 'cancel' === $action ) {
					return new ClientResult(
						ClientResult::FINISHED,
						[
							'http_status' => $code,
							'message'     => __( 'The job already ended, there is nothing to cancel (409).', 'rocket' ),
						]
					);
				}

				// The job belongs to another license (another site owner): its id is not given.
				if ( null !== $decoded && 'site_busy' === ( $decoded['error'] ?? '' ) ) {
					return new ClientResult(
						ClientResult::SITE_BUSY,
						[
							'http_status' => $code,
							'message'     => __( 'A test started with another WP Rocket license is running on this site (409). Wait for it to end.', 'rocket' ),
						]
					);
				}

				return new ClientResult(
					ClientResult::CONFLICT,
					[
						'http_status' => $code,
						'job_id'      => null !== $decoded && isset( $decoded['jobId'] ) && is_string( $decoded['jobId'] ) ? $decoded['jobId'] : '',
						'message'     => __( 'This site already has a running job (409).', 'rocket' ),
					]
				);
			case 429:
			case 503:
				$retry_after = (int) wp_remote_retrieve_header( $response, 'retry-after' );

				return new ClientResult(
					ClientResult::BUSY,
					[
						'http_status' => $code,
						'retry_after' => max( 0, min( DAY_IN_SECONDS, $retry_after ) ),
						'message'     => sprintf(
							// translators: %1$d = HTTP status, %2$d = seconds.
							__( 'The service is busy (%1$d). Try again in %2$d seconds.', 'rocket' ),
							$code,
							max( 0, min( DAY_IN_SECONDS, $retry_after ) )
						),
					]
				);
			default:
				return new ClientResult(
					ClientResult::ERROR,
					[
						'http_status' => $code,
						'message'     => sprintf(
							// translators: %d = HTTP status.
							__( 'The service answered with an unexpected status (%d).', 'rocket' ),
							$code
						) . $suffix,
					]
				);
		}
	}

	/**
	 * Keeps only the fields the plugin needs from a status answer.
	 *
	 * @param array $decoded Decoded answer.
	 *
	 * @return array
	 */
	private function parse_status( array $decoded ): array {
		$step   = isset( $decoded['step']['type'] ) && is_string( $decoded['step']['type'] ) ? $decoded['step']['type'] : '';
		$error  = isset( $decoded['error'] ) && is_scalar( $decoded['error'] ) ? $this->clean( (string) $decoded['error'], [] ) : '';
		$result = isset( $decoded['result'] ) && is_array( $decoded['result'] ) ? $decoded['result'] : null;

		return [
			'state'            => JobStore::cut( $decoded['state'], 50 ),
			'step'             => JobStore::cut( $step, 50 ),
			'ui_steps'         => StepMap::ui_steps( $decoded['steps'] ?? [], $decoded['state'] ),
			'settings'         => null === $result ? [] : $this->parse_settings( $result ),
			'error'            => JobStore::cut( $error, 100 ),
			'cancel_requested' => ! empty( $decoded['cancelRequested'] ),
			'summary'          => null === $result ? null : [
				'outcome'          => isset( $result['outcome'] ) && is_scalar( $result['outcome'] ) ? JobStore::cut( (string) $result['outcome'], 50 ) : '',
				'restore_verified' => true === ( $result['restore']['verified'] ?? null ),
				'restore_full'     => 'full' === ( $result['restore']['mode'] ?? null ),
				'enabled'          => isset( $result['enabled'] ) && is_array( $result['enabled'] ) ? count( $result['enabled'] ) : 0,
				'disabled'         => isset( $result['disabled'] ) && is_array( $result['disabled'] ) ? count( $result['disabled'] ) : 0,
				'failure_reason'   => isset( $result['failure']['reason'] ) && is_scalar( $result['failure']['reason'] ) ? JobStore::cut( $this->clean( (string) $result['failure']['reason'], [] ), 100 ) : '',
			],
		];
	}

	/**
	 * Lists each tested option with its final status from the job result.
	 *
	 * @param array $result Service job result.
	 *
	 * @return array[] Rows of [ 'option', 'status' ], cleaned by JobStore::clean_settings().
	 */
	private function parse_settings( array $result ): array {
		$rows = [];

		foreach ( $this->list_of( $result, 'enabled' ) as $entry ) {
			if ( is_array( $entry ) ) {
				$rows[] = [
					'option' => $entry['option'] ?? null,
					'status' => $entry['status'] ?? null,
				];
			}
		}

		$groups = [
			'disabled'       => JobStore::SETTING_DISABLED,
			'couldNotVerify' => JobStore::SETTING_COULD_NOT_VERIFY,
		];

		foreach ( $groups as $field => $status ) {
			foreach ( $this->list_of( $result, $field ) as $entry ) {
				if ( ! is_array( $entry ) ) {
					continue;
				}

				foreach ( $this->list_of( $entry, 'options' ) as $option ) {
					$rows[] = [
						'option' => $option,
						'status' => $status,
					];
				}
			}
		}

		return JobStore::clean_settings( $rows );
	}

	/**
	 * Gets a list field, or an empty list when it is missing or not a list.
	 *
	 * @param array  $data Decoded data.
	 * @param string $key  Field name.
	 *
	 * @return array
	 */
	private function list_of( array $data, string $key ): array {
		return is_array( $data[ $key ] ?? null ) ? $data[ $key ] : [];
	}

	/**
	 * Gets the names of the fields the service refused on a 400 (`errors[].field`).
	 *
	 * @param array|null $decoded Decoded body.
	 *
	 * @return string[]
	 */
	private function parse_error_fields( $decoded ): array {
		if ( null === $decoded || ! isset( $decoded['errors'] ) || ! is_array( $decoded['errors'] ) ) {
			return [];
		}

		$fields = [];

		foreach ( array_slice( $decoded['errors'], 0, 100 ) as $error ) {
			if ( is_array( $error ) && isset( $error['field'] ) && is_string( $error['field'] ) ) {
				$fields[] = JobStore::cut( $error['field'], 100 );
			}
		}

		return $fields;
	}

	/**
	 * Gets the option names the service listed on a 400.
	 *
	 * @param array|null $decoded Decoded body.
	 *
	 * @return string[]
	 */
	private function parse_options( $decoded ): array {
		if ( null === $decoded || ! isset( $decoded['options'] ) || ! is_array( $decoded['options'] ) ) {
			return [];
		}

		$names = [];

		foreach ( array_slice( $decoded['options'], 0, 100 ) as $name ) {
			if ( is_string( $name ) ) {
				$names[] = JobStore::cut( $name, 100 );
			}
		}

		return $names;
	}

	/**
	 * Checks if an address has the same scheme, host and port as the configured one.
	 *
	 * @param string $service_url Address to check.
	 *
	 * @return bool
	 */
	private function is_configured_service( string $service_url ): bool {
		$configured = $this->config->get_url();

		if ( '' === $configured || '' === $service_url ) {
			return false;
		}

		$saved   = wp_parse_url( $service_url );
		$current = wp_parse_url( $configured );

		if ( ! is_array( $saved ) || ! is_array( $current ) || empty( $saved['host'] ) || empty( $saved['scheme'] ) ) {
			return false;
		}

		return 'https' === strtolower( $saved['scheme'] )
			&& strtolower( $saved['host'] ) === strtolower( $current['host'] )
			&& (int) ( $saved['port'] ?? 443 ) === (int) ( $current['port'] ?? 443 )
			&& ! isset( $saved['user'] )
			&& ! isset( $saved['pass'] );
	}

	/**
	 * Makes a plain, bounded text without markup or secrets.
	 *
	 * Every non-empty secret is replaced here, whatever its length. The job log scrubber (LogScrubber) skips keys
	 * shorter than its minimum length instead, because it rewrites a whole service answer and a one-character key
	 * would garble it; a real license key has 8 characters, so both remove it.
	 *
	 * @param string $text    Text.
	 * @param array  $secrets Values to remove.
	 *
	 * @return string
	 */
	private function clean( string $text, array $secrets ): string {
		// Strip the markup first: a secret split by a tag would otherwise survive the redaction.
		$text = trim( wp_strip_all_tags( $text ) );

		foreach ( $secrets as $secret ) {
			if ( '' !== $secret ) {
				$text = str_replace( (string) $secret, '[redacted]', $text );
			}
		}

		return JobStore::cut( $text, 300 );
	}

	/**
	 * Builds a result for a call that was not sent.
	 *
	 * @param string $message Plain message.
	 *
	 * @return ClientResult
	 */
	private function refused( string $message ): ClientResult {
		return new ClientResult( ClientResult::REFUSED, [ 'message' => $message ] );
	}

	/**
	 * Builds a result for a body that does not decode or lacks a needed field.
	 *
	 * @param int $code HTTP status.
	 *
	 * @return ClientResult
	 */
	private function invalid_response( int $code ): ClientResult {
		return new ClientResult(
			ClientResult::INVALID_RESPONSE,
			[
				'http_status' => $code,
				'message'     => __( 'The answer of the service could not be read.', 'rocket' ),
			]
		);
	}
}
