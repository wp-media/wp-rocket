<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * The outcome of one call to the service, in a form the screen and the actions can read
 * without ever seeing a raw body, a header, the Application Password or the license key.
 */
class ClientResult {
	const OK               = 'ok';
	const INVALID          = 'invalid'; // 400.
	const UNAUTHORIZED     = 'unauthorized'; // 401.
	const NOT_FOUND        = 'not_found'; // 404.
	const CONFLICT         = 'conflict'; // 409 job_already_running on start: a job of this site owner already runs.
	const SITE_BUSY        = 'site_busy'; // 409 site_busy on start: a job of another license runs on this site.
	const FINISHED         = 'finished'; // 409 on cancel: the job already ended.
	const BUSY             = 'busy'; // 429 or 503.
	const TIMEOUT          = 'timeout'; // The outcome of the call is unknown.
	const ERROR            = 'error'; // Any other failure.
	const REFUSED          = 'refused'; // Nothing was sent.
	const TOO_LARGE        = 'too_large';
	const INVALID_RESPONSE = 'invalid_response'; // The body does not decode or lacks what the call needs.

	/**
	 * Kind of result.
	 *
	 * @var string
	 */
	private $kind;

	/**
	 * HTTP status, 0 when there was no answer.
	 *
	 * @var int
	 */
	private $http_status;

	/**
	 * Plain message for the tester.
	 *
	 * @var string
	 */
	private $message;

	/**
	 * Job id, set on 201 and 409.
	 *
	 * @var string
	 */
	private $job_id;

	/**
	 * Seconds to wait, from Retry-After.
	 *
	 * @var int
	 */
	private $retry_after;

	/**
	 * Option names the service listed on a 400.
	 *
	 * @var string[]
	 */
	private $options;

	/**
	 * Parsed fields (status) or the decoded answer (job).
	 *
	 * @var array
	 */
	private $data;

	/**
	 * Constructor.
	 *
	 * @param string $kind   One of the kind constants.
	 * @param array  $fields Optional: http_status, message, job_id, retry_after, options, data.
	 */
	public function __construct( string $kind, array $fields = [] ) {
		$this->kind        = $kind;
		$this->http_status = (int) ( $fields['http_status'] ?? 0 );
		$this->message     = (string) ( $fields['message'] ?? '' );
		$this->job_id      = (string) ( $fields['job_id'] ?? '' );
		$this->retry_after = (int) ( $fields['retry_after'] ?? 0 );
		$this->options     = (array) ( $fields['options'] ?? [] );
		$this->data        = (array) ( $fields['data'] ?? [] );
	}

	/**
	 * Checks if the call succeeded.
	 *
	 * @return bool
	 */
	public function is_ok(): bool {
		return self::OK === $this->kind;
	}

	/**
	 * Checks if a status answer cannot be trusted or read: a job is then left as it is, never revoked on a guess.
	 *
	 * @return bool
	 */
	public function is_unreadable(): bool {
		return in_array( $this->kind, [ self::NOT_FOUND, self::INVALID, self::TOO_LARGE, self::INVALID_RESPONSE ], true );
	}

	/**
	 * Gets the kind.
	 *
	 * @return string
	 */
	public function kind(): string {
		return $this->kind;
	}

	/**
	 * Gets the HTTP status.
	 *
	 * @return int
	 */
	public function http_status(): int {
		return $this->http_status;
	}

	/**
	 * Gets the plain message.
	 *
	 * @return string
	 */
	public function message(): string {
		return $this->message;
	}

	/**
	 * Gets the job id.
	 *
	 * @return string
	 */
	public function job_id(): string {
		return $this->job_id;
	}

	/**
	 * Gets the seconds to wait.
	 *
	 * @return int
	 */
	public function retry_after(): int {
		return $this->retry_after;
	}

	/**
	 * Gets the option names the service listed.
	 *
	 * @return string[]
	 */
	public function options(): array {
		return $this->options;
	}

	/**
	 * Gets the parsed fields or decoded answer.
	 *
	 * @return array
	 */
	public function data(): array {
		return $this->data;
	}
}
