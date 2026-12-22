<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * The last jobs of the AI configurator test, their state machine and the lock that lets one request through.
 *
 * Only a short summary and each tested option's status are kept, never the full result, the Application Password,
 * the license key or any request data: every record is rebuilt from a whitelist before it is saved.
 *
 * States: starting, running, cancel_requested, cancel_failed (the four active ones), then final or abandoned.
 */
class JobStore {
	const OPTION = 'rocket_auto_config_jobs';
	const LOCK   = 'rocket_auto_config_lock';

	const STARTING         = 'starting';
	const RUNNING          = 'running';
	const CANCEL_REQUESTED = 'cancel_requested';
	const CANCEL_FAILED    = 'cancel_failed';
	const FINAL            = 'final';
	const ABANDONED        = 'abandoned';

	/**
	 * States of a job that is not over.
	 *
	 * @var string[]
	 */
	const ACTIVE_STATES = [ self::STARTING, self::RUNNING, self::CANCEL_REQUESTED, self::CANCEL_FAILED ];

	/**
	 * The service's exact job id shape (src/lib/ids.ts in the service), without delimiters, so a route can reuse it.
	 *
	 * @var string
	 */
	const JOB_ID_REGEX = 'CONFIG--[0-9A-HJKMNP-TV-Z]{26}';

	/**
	 * The full pattern of a job id. The id comes from the service and is used in URLs.
	 *
	 * @var string
	 */
	const JOB_ID_PATTERN = '/^' . self::JOB_ID_REGEX . '$/';

	/**
	 * Number of jobs kept.
	 *
	 * @var int
	 */
	const MAX_JOBS = 50;

	/**
	 * A lock older than this (seconds) is taken over, as core's WP_Upgrader::create_lock() does.
	 *
	 * @var int
	 */
	const LOCK_TIMEOUT = 120;

	/**
	 * A job with no final answer after this (seconds) is abandoned. It matches the 1 hour life of the Application Password.
	 *
	 * @var int
	 */
	const STALE_AFTER = HOUR_IN_SECONDS;

	/**
	 * Service states that mean the job is over.
	 *
	 * @var string[]
	 */
	const SERVICE_FINAL_STATES = [ 'succeeded', 'failed', 'cancelled' ];

	/**
	 * Service states that mean the job is not over.
	 *
	 * @var string[]
	 */
	const SERVICE_ACTIVE_STATES = [ 'queued', 'running' ];

	/**
	 * Tested option kept on and verified.
	 *
	 * @var string
	 */
	const SETTING_ENABLED = 'enabled';

	/**
	 * Tested option kept on, but the service could not verify it.
	 *
	 * @var string
	 */
	const SETTING_ENABLED_UNVERIFIED = 'enabled_unverified';

	/**
	 * Tested option switched off because it broke the site.
	 *
	 * @var string
	 */
	const SETTING_DISABLED = 'disabled';

	/**
	 * Tested option the service could not verify either way.
	 *
	 * @var string
	 */
	const SETTING_COULD_NOT_VERIFY = 'could_not_verify';

	/**
	 * Final statuses of a tested option.
	 *
	 * @var string[]
	 */
	const SETTING_STATUSES = [ self::SETTING_ENABLED, self::SETTING_ENABLED_UNVERIFIED, self::SETTING_DISABLED, self::SETTING_COULD_NOT_VERIFY ];

	/**
	 * Tested options kept per job (the service's catalog has far fewer).
	 *
	 * @var int
	 */
	const MAX_SETTINGS = 100;

	/**
	 * Values of a job's plugin_restored field once the plugin put the settings back itself: all of them as they were
	 * (full), or some changed by another plugin or setting (partial). An empty string means it did not.
	 *
	 * @var string[]
	 */
	const PLUGIN_RESTORED_VALUES = [ 'full', 'partial' ];

	/**
	 * Shape of a job's ref, the link to its settings copy (Snapshot): the output of wp_generate_uuid4().
	 *
	 * @var string
	 */
	const REF_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

	/**
	 * Options a customer can switch off with Save: the tested options a job can keep on, a fixed list so a row of the
	 * service never names the setting that gets written.
	 *
	 * @var string[]
	 */
	const TOGGLE_OPTIONS = [
		'lazyload',
		'lazyload_iframes',
		'lazyload_youtube',
		'lazyload_css_bg_img',
		'image_dimensions',
		'host_fonts_locally',
		'auto_preload_fonts',
		'defer_all_js',
		'minify_css',
		'minify_js',
	];

	/**
	 * Value of the lock this instance took, null when it holds none.
	 *
	 * @var string|null
	 */
	private $lock_value = null;

	/**
	 * Cuts a text to at most $length bytes without splitting a multibyte character, so it still encodes to JSON.
	 *
	 * @param string $text   Text.
	 * @param int    $length Maximum length in bytes.
	 *
	 * @return string
	 */
	public static function cut( string $text, int $length ): string {
		return function_exists( 'mb_strcut' ) ? mb_strcut( $text, 0, $length, 'UTF-8' ) : substr( $text, 0, $length );
	}

	/**
	 * Keeps rows with a key-safe option and a known status, once per option, at most MAX_SETTINGS.
	 * Invalid names are dropped, not rewritten, so they cannot become another option.
	 *
	 * @param mixed $rows Rows of [ 'option', 'status' ].
	 *
	 * @return array[]
	 */
	public static function clean_settings( $rows ): array {
		if ( ! is_array( $rows ) ) {
			return [];
		}

		$kept = [];

		foreach ( $rows as $row ) {
			if ( ! self::is_valid_setting_row( $row ) || isset( $kept[ $row['option'] ] ) ) {
				continue;
			}

			$kept[ $row['option'] ] = [
				'option' => $row['option'],
				'status' => $row['status'],
			];

			if ( count( $kept ) >= self::MAX_SETTINGS ) {
				break;
			}
		}

		return array_values( $kept );
	}

	/**
	 * Checks if a settings row has a key-safe option name and a known status.
	 *
	 * @param mixed $row Row of [ 'option', 'status' ].
	 *
	 * @return bool
	 */
	private static function is_valid_setting_row( $row ): bool {
		if ( ! is_array( $row ) || ! is_string( $row['option'] ?? null ) || ! is_string( $row['status'] ?? null ) ) {
			return false;
		}

		return 1 === preg_match( '/^[a-z0-9_\-]{1,100}$/', $row['option'] ) && in_array( $row['status'], self::SETTING_STATUSES, true );
	}

	/**
	 * Checks if a job id has the service's pattern.
	 *
	 * @param mixed $job_id Job id.
	 *
	 * @return bool
	 */
	public static function is_valid_id( $job_id ): bool {
		return is_string( $job_id ) && 1 === preg_match( self::JOB_ID_PATTERN, $job_id );
	}

	/**
	 * Takes the lock. Only one request gets it; a lock older than LOCK_TIMEOUT is taken over atomically.
	 *
	 * @param int|null $now Current time, for tests.
	 *
	 * @return bool
	 */
	public function lock( ?int $now = null ): bool {
		global $wpdb;

		$now = $now ?? time();

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->query(
			$wpdb->prepare(
				"INSERT IGNORE INTO `{$wpdb->options}` ( `option_name`, `option_value`, `autoload` ) VALUES ( %s, %s, 'no' ) /* LOCK */",
				self::LOCK,
				(string) $now
			)
		);

		if ( $inserted ) {
			$this->lock_value = (string) $now;
			$this->forget_cache( self::LOCK );

			return true;
		}

		$held_since = $wpdb->get_var(
			$wpdb->prepare( "SELECT `option_value` FROM `{$wpdb->options}` WHERE `option_name` = %s", self::LOCK )
		);

		if ( null === $held_since || (int) $held_since > $now - self::LOCK_TIMEOUT ) {
			return false;
		}

		// Take over only if nobody else did meanwhile: the old value must still be there.
		$taken = $wpdb->query(
			$wpdb->prepare(
				"UPDATE `{$wpdb->options}` SET `option_value` = %s WHERE `option_name` = %s AND `option_value` = %s",
				(string) $now,
				self::LOCK,
				(string) $held_since
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$this->forget_cache( self::LOCK );

		if ( 1 === (int) $taken ) {
			$this->lock_value = (string) $now;

			return true;
		}

		return false;
	}

	/**
	 * Releases the lock this instance holds. If the lock was taken over meanwhile (it had expired), the new
	 * holder's lock stays. An instance that holds no lock (lock() returned false) removes nothing.
	 *
	 * @return void
	 */
	public function unlock(): void {
		global $wpdb;

		if ( null === $this->lock_value ) {
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete(
			$wpdb->options,
			[
				'option_name'  => self::LOCK,
				'option_value' => $this->lock_value,
			]
		);

		$this->lock_value = null;

		$this->forget_cache( self::LOCK );
	}

	/**
	 * Gets every kept job, oldest first.
	 *
	 * @return array[]
	 */
	public function all(): array {
		return $this->read();
	}

	/**
	 * Gets a job by its service job id.
	 *
	 * @param string $job_id Job id.
	 *
	 * @return array|null
	 */
	public function get( string $job_id ): ?array {
		foreach ( $this->read() as $job ) {
			if ( '' !== $job_id && $job_id === $job['id'] ) {
				return $job;
			}
		}

		return null;
	}

	/**
	 * Gets a job by its ref, the link to its settings copy.
	 *
	 * @param string $ref Job ref.
	 *
	 * @return array|null Null for an empty ref or when no job has it.
	 */
	public function find_by_ref( string $ref ): ?array {
		if ( '' === $ref ) {
			return null;
		}

		foreach ( $this->read() as $job ) {
			if ( $ref === $job['ref'] ) {
				return $job;
			}
		}

		return null;
	}

	/**
	 * Gets the newest kept job.
	 *
	 * @return array|null
	 */
	public function last(): ?array {
		$jobs = $this->read();
		$last = end( $jobs );

		return false === $last ? null : $last;
	}

	/**
	 * Tells if Save can be offered for a job: it is the last job, it ended well, it was not saved yet and it kept at
	 * least one setting Save can switch off. The stored job decides, never the array given.
	 *
	 * @param array $job Job, only its id is read.
	 *
	 * @return bool
	 */
	public function is_saveable( array $job ): bool {
		$id     = (string) ( $job['id'] ?? '' );
		$stored = $this->last();

		if ( '' === $id || null === $stored || $id !== $stored['id'] ) {
			return false;
		}

		if ( self::FINAL !== $stored['state'] || 'succeeded' !== $stored['service_state'] || $stored['saved'] ) {
			return false;
		}

		return [] !== self::toggleable_options( $stored );
	}

	/**
	 * Lists the options of a job's rows that Save can switch off: kept on, and in TOGGLE_OPTIONS.
	 *
	 * @param array $job Job.
	 *
	 * @return string[]
	 */
	public static function toggleable_options( array $job ): array {
		$options = [];

		foreach ( (array) ( $job['settings'] ?? [] ) as $row ) {
			if (
				is_array( $row )
				&& in_array( $row['status'] ?? '', [ self::SETTING_ENABLED, self::SETTING_ENABLED_UNVERIFIED ], true )
				&& in_array( $row['option'] ?? '', self::TOGGLE_OPTIONS, true )
			) {
				$options[] = $row['option'];
			}
		}

		return array_values( array_unique( $options ) );
	}

	/**
	 * Tells whether the settings of a job are proven to be back as they were before the test: the service verified a
	 * full restore of a final job, or the plugin put them back itself. Any other job may still have test settings on.
	 *
	 * @param array $job Job.
	 *
	 * @return bool
	 */
	public static function is_restore_proven( array $job ): bool {
		if ( in_array( $job['plugin_restored'] ?? '', self::PLUGIN_RESTORED_VALUES, true ) ) {
			return true;
		}

		return self::FINAL === ( $job['state'] ?? '' )
			&& true === ( $job['summary']['restore_verified'] ?? null )
			&& true === ( $job['summary']['restore_full'] ?? null );
	}

	/**
	 * Marks a final job as saved, so Save is never offered again.
	 *
	 * @param string $job_id Job id.
	 *
	 * @return bool True when the job is saved after the call, false when it is unknown, not final or the write failed.
	 */
	public function mark_saved( string $job_id ): bool {
		$jobs  = $this->read();
		$index = $this->index_of( $jobs, $job_id );

		if ( null === $index || self::FINAL !== $jobs[ $index ]['state'] || $jobs[ $index ]['saved'] ) {
			return false;
		}

		$jobs[ $index ]['saved'] = true;
		$this->write( $jobs );

		$stored = $this->get( $job_id );

		return null !== $stored && $stored['saved'];
	}

	/**
	 * Records that the plugin put the job's settings back itself: 'full' when every copied value was read back,
	 * 'partial' when another plugin or setting changed some of them.
	 *
	 * @param string $ref   Job ref.
	 * @param bool   $exact Whether every copied value was read back.
	 *
	 * @return bool False when no job has the ref.
	 */
	public function mark_plugin_restored( string $ref, bool $exact ): bool {
		if ( '' === $ref ) {
			return false;
		}

		$jobs = $this->read();

		foreach ( $jobs as $index => $job ) {
			if ( $ref === $job['ref'] ) {
				$jobs[ $index ]['plugin_restored'] = $exact ? 'full' : 'partial';
				$this->write( $jobs );

				return true;
			}
		}

		return false;
	}

	/**
	 * Gets the job in an active state: starting, running, cancel_requested or cancel_failed.
	 *
	 * @return array|null
	 */
	public function active(): ?array {
		foreach ( array_reverse( $this->read() ) as $job ) {
			if ( in_array( $job['state'], self::ACTIVE_STATES, true ) ) {
				return $job;
			}
		}

		return null;
	}

	/**
	 * Gives, without writing, the active jobs older than the stale limit.
	 *
	 * @param int|null $now Current time, for tests.
	 *
	 * @return array[]
	 */
	public function stale_jobs( ?int $now = null ): array {
		$now = $now ?? time();

		return array_values(
			array_filter(
				$this->read(),
				function ( array $job ) use ( $now ): bool {
					return $this->is_stale( $job, $now );
				}
			)
		);
	}

	/**
	 * Saves a job in the starting state, before the password is minted. It has no service job id yet.
	 *
	 * @param int      $user_id     User who starts it.
	 * @param string   $service_url Service address used.
	 * @param int|null $now         Current time, for tests.
	 * @param array    $targets     Pages the test covers, each one `array{id: string, url: string}`.
	 * @param string   $ref         Link to the settings copy taken for this job, empty when there is none.
	 *
	 * @return void
	 */
	public function save_starting( int $user_id, string $service_url, ?int $now = null, array $targets = [], string $ref = '' ): void {
		$jobs   = $this->read();
		$jobs[] = [
			'id'          => '',
			'user_id'     => $user_id,
			'service_url' => $service_url,
			'started'     => $now ?? time(),
			'state'       => self::STARTING,
			'step'        => '',
			'error'       => '',
			'summary'     => null,
			'targets'     => $targets,
			'ref'         => $ref,
		];

		$this->write( $jobs );
	}

	/**
	 * Removes the job in the starting state, after a failed start.
	 *
	 * @return void
	 */
	public function drop_starting(): void {
		$jobs = $this->read();
		$kept = array_values(
			array_filter(
				$jobs,
				function ( $job ) {
					return self::STARTING !== $job['state'];
				}
			)
		);

		if ( count( $kept ) !== count( $jobs ) ) {
			$this->write( $kept );
		}
	}

	/**
	 * Moves the starting job to running with the id the service returned.
	 *
	 * @param string $job_id Job id from the service.
	 *
	 * @return bool False when the id is invalid or there is no starting job.
	 */
	public function set_running( string $job_id ): bool {
		if ( ! self::is_valid_id( $job_id ) ) {
			return false;
		}

		$jobs = $this->read();

		foreach ( $jobs as $index => $job ) {
			if ( self::STARTING === $job['state'] ) {
				$jobs[ $index ]['id']    = $job_id;
				$jobs[ $index ]['state'] = self::RUNNING;
				$this->write( $jobs );

				return true;
			}
		}

		return false;
	}

	/**
	 * Tracks a job the service says already runs on this site (409).
	 *
	 * The starting record becomes that job, or the record that already has the id is updated. Either way
	 * the owner is unknown (0), the start time is now and the state is running. The pages of a starting record
	 * are forgotten: the job that runs was started elsewhere, with pages this site does not know.
	 *
	 * @param string   $job_id Job id from the service.
	 * @param int|null $now    Current time, for tests.
	 *
	 * @return bool False when the id is invalid.
	 */
	public function track_existing( string $job_id, ?int $now = null ): bool {
		if ( ! self::is_valid_id( $job_id ) ) {
			return false;
		}

		$now      = $now ?? time();
		$jobs     = $this->read();
		$existing = null;
		$starting = null;

		foreach ( $jobs as $index => $job ) {
			if ( $job_id === $job['id'] ) {
				$existing = $index;
			} elseif ( self::STARTING === $job['state'] && null === $starting ) {
				$starting = $index;
			}
		}

		if ( null !== $existing ) {
			$target = $existing;

			if ( null !== $starting ) {
				unset( $jobs[ $starting ] );
			}
		} elseif ( null !== $starting ) {
			$target                     = $starting;
			$jobs[ $target ]['targets'] = [];
		} else {
			$jobs[] = $this->blank();
			$target = count( $jobs ) - 1;
		}

		$jobs[ $target ]['id']      = $job_id;
		$jobs[ $target ]['user_id'] = 0;
		$jobs[ $target ]['started'] = $now;
		$jobs[ $target ]['state']   = self::RUNNING;

		$this->write( array_values( $jobs ) );

		return true;
	}

	/**
	 * Applies a status answer to a job.
	 *
	 * The service states queued and running keep the job active; succeeded, failed and cancelled make it final.
	 * A final or abandoned job only gets its stored fields refreshed: its state never changes.
	 *
	 * @param string $job_id Job id.
	 * @param array  $parsed Parsed status fields (ClientResult::data() of Client::status()).
	 *
	 * @return bool True only when the job just moved from an active state to final.
	 */
	public function apply_status( string $job_id, array $parsed ): bool {
		$jobs  = $this->read();
		$index = $this->index_of( $jobs, $job_id );
		$state = isset( $parsed['state'] ) && is_string( $parsed['state'] ) ? $parsed['state'] : '';

		if ( null === $index ) {
			return false;
		}

		$known = in_array( $state, self::SERVICE_FINAL_STATES, true ) || in_array( $state, self::SERVICE_ACTIVE_STATES, true );

		if ( ! $known ) {
			return false;
		}

		$job     = $jobs[ $index ];
		$stored  = $job;
		$before  = $job['state'];
		$was_on  = in_array( $before, self::ACTIVE_STATES, true );
		$to_over = in_array( $state, self::SERVICE_FINAL_STATES, true );

		$job['step']          = isset( $parsed['step'] ) ? (string) $parsed['step'] : $job['step'];
		$job['ui_steps']      = isset( $parsed['ui_steps'] ) && is_array( $parsed['ui_steps'] ) ? $parsed['ui_steps'] : $job['ui_steps'];
		$job['settings']      = isset( $parsed['settings'] ) && is_array( $parsed['settings'] ) ? $parsed['settings'] : $job['settings'];
		$job['service_state'] = $state;
		$job['error']         = isset( $parsed['error'] ) ? (string) $parsed['error'] : '';
		$job['summary']       = isset( $parsed['summary'] ) && is_array( $parsed['summary'] ) ? $parsed['summary'] : $job['summary'];

		if ( $was_on ) {
			if ( $to_over ) {
				$job['state'] = self::FINAL;
			} elseif ( ! empty( $parsed['cancel_requested'] ) && in_array( $before, [ self::RUNNING, self::CANCEL_FAILED, self::STARTING ], true ) ) {
				$job['state'] = self::CANCEL_REQUESTED;
			} elseif ( self::STARTING === $before ) {
				$job['state'] = self::RUNNING;
			}
		}

		if ( $this->clean_job( $job ) !== $stored ) {
			$jobs[ $index ] = $job;
			$this->write( $jobs );
		}

		return $was_on && self::FINAL === $job['state'];
	}

	/**
	 * Marks a cancel as asked for. Allowed only from running or cancel_failed, so a late answer cannot reopen a final job.
	 *
	 * @param string $job_id Job id.
	 *
	 * @return bool True when the state changed.
	 */
	public function mark_cancel_requested( string $job_id ): bool {
		return $this->transition( $job_id, [ self::RUNNING, self::CANCEL_FAILED ], self::CANCEL_REQUESTED );
	}

	/**
	 * Marks a cancel as failed, so Cancel can be retried. Allowed only from running or cancel_failed.
	 *
	 * @param string $job_id Job id.
	 *
	 * @return bool True when the state changed.
	 */
	public function mark_cancel_failed( string $job_id ): bool {
		return $this->transition( $job_id, [ self::RUNNING, self::CANCEL_FAILED ], self::CANCEL_FAILED );
	}

	/**
	 * Moves every active job older than the stale limit to abandoned.
	 *
	 * @param int|null $now Current time, for tests.
	 *
	 * @return array[] The jobs it just moved: the caller revokes the password when this is not empty.
	 */
	public function abandon_stale( ?int $now = null ): array {
		$now = $now ?? time();

		return $this->abandon_where(
			function ( array $job ) use ( $now ): bool {
				return $this->is_stale( $job, $now );
			}
		);
	}

	/**
	 * Moves every active job to abandoned, whatever its age.
	 *
	 * @return array[] The jobs it just moved.
	 */
	public function abandon_active(): array {
		return $this->abandon_where(
			function ( array $job ): bool {
				return in_array( $job['state'], self::ACTIVE_STATES, true );
			}
		);
	}

	/**
	 * Moves the jobs a test matches to abandoned, in one write.
	 *
	 * @param callable $matches Gets a job, returns true when it is abandoned.
	 *
	 * @return array[] The jobs it just moved.
	 */
	private function abandon_where( callable $matches ): array {
		$jobs  = $this->read();
		$moved = [];

		foreach ( $jobs as $index => $job ) {
			if ( $matches( $job ) ) {
				$jobs[ $index ]['state'] = self::ABANDONED;
				$moved[]                 = $jobs[ $index ];
			}
		}

		if ( [] !== $moved ) {
			$this->write( $jobs );
		}

		return $moved;
	}

	/**
	 * Moves a job to a new state only from the allowed ones.
	 *
	 * @param string   $job_id  Job id.
	 * @param string[] $allowed States it may move from.
	 * @param string   $to      New state.
	 *
	 * @return bool True when the state changed.
	 */
	private function transition( string $job_id, array $allowed, string $to ): bool {
		$jobs  = $this->read();
		$index = $this->index_of( $jobs, $job_id );

		if ( null === $index || ! in_array( $jobs[ $index ]['state'], $allowed, true ) || $to === $jobs[ $index ]['state'] ) {
			return false;
		}

		$jobs[ $index ]['state'] = $to;
		$this->write( $jobs );

		return true;
	}

	/**
	 * Checks if a job is active and past the stale limit.
	 *
	 * @param array $job Job.
	 * @param int   $now Current time.
	 *
	 * @return bool
	 */
	private function is_stale( array $job, int $now ): bool {
		return in_array( $job['state'], self::ACTIVE_STATES, true ) && $job['started'] <= $now - self::STALE_AFTER;
	}

	/**
	 * Finds the position of a job by its id.
	 *
	 * @param array  $jobs   Jobs.
	 * @param string $job_id Job id.
	 *
	 * @return int|null
	 */
	private function index_of( array $jobs, string $job_id ): ?int {
		if ( '' === $job_id ) {
			return null;
		}

		foreach ( $jobs as $index => $job ) {
			if ( $job_id === $job['id'] ) {
				return $index;
			}
		}

		return null;
	}

	/**
	 * Reads the jobs, bypassing the object cache: a request that holds the lock must see what the last one saved.
	 *
	 * @return array[]
	 */
	private function read(): array {
		$this->forget_cache( self::OPTION );

		$saved = get_option( self::OPTION, [] );

		if ( ! is_array( $saved ) ) {
			return [];
		}

		$jobs = [];

		foreach ( $saved as $job ) {
			if ( is_array( $job ) ) {
				$jobs[] = $this->clean_job( $job );
			}
		}

		return $jobs;
	}

	/**
	 * Saves the last jobs, rebuilt from the whitelist. The option is not autoloaded.
	 *
	 * @param array[] $jobs Jobs.
	 *
	 * @return void
	 */
	private function write( array $jobs ): void {
		$jobs = array_map( [ $this, 'clean_job' ], array_values( $jobs ) );

		update_option( self::OPTION, array_slice( $jobs, -self::MAX_JOBS ), false );
	}

	/**
	 * Rebuilds a job from the whitelist of fields, so nothing else (password, license key, request data) is ever saved.
	 *
	 * @param array $job Job.
	 *
	 * @return array
	 */
	private function clean_job( array $job ): array {
		$summary = null;

		if ( isset( $job['summary'] ) && is_array( $job['summary'] ) ) {
			$summary = [
				'outcome'          => self::cut( (string) ( $job['summary']['outcome'] ?? '' ), 50 ),
				'restore_verified' => ! empty( $job['summary']['restore_verified'] ),
				'restore_full'     => ! empty( $job['summary']['restore_full'] ),
				'enabled'          => (int) ( $job['summary']['enabled'] ?? 0 ),
				'disabled'         => (int) ( $job['summary']['disabled'] ?? 0 ),
				'failure_reason'   => self::cut( (string) ( $job['summary']['failure_reason'] ?? '' ), 100 ),
			];
		}

		$state = (string) ( $job['state'] ?? self::ABANDONED );

		if ( ! in_array( $state, array_merge( self::ACTIVE_STATES, [ self::FINAL, self::ABANDONED ] ), true ) ) {
			$state = self::ABANDONED;
		}

		$service_state = (string) ( $job['service_state'] ?? '' );

		if ( ! in_array( $service_state, array_merge( self::SERVICE_FINAL_STATES, self::SERVICE_ACTIVE_STATES ), true ) ) {
			$service_state = '';
		}

		$plugin_restored = $job['plugin_restored'] ?? '';
		$ref             = $job['ref'] ?? '';

		return [
			'id'              => (string) ( $job['id'] ?? '' ),
			'user_id'         => (int) ( $job['user_id'] ?? 0 ),
			'service_url'     => self::cut( (string) ( $job['service_url'] ?? '' ), 300 ),
			'started'         => (int) ( $job['started'] ?? 0 ),
			'state'           => $state,
			'service_state'   => $service_state,
			'step'            => self::cut( (string) ( $job['step'] ?? '' ), 50 ),
			'ui_steps'        => StepMap::clean_ui_steps( $job['ui_steps'] ?? null ),
			'error'           => self::cut( (string) ( $job['error'] ?? '' ), 100 ),
			'summary'         => $summary,
			'settings'        => self::clean_settings( $job['settings'] ?? null ),
			'targets'         => $this->clean_targets( $job['targets'] ?? [] ),
			'saved'           => ! empty( $job['saved'] ),
			'plugin_restored' => in_array( $plugin_restored, self::PLUGIN_RESTORED_VALUES, true ) ? $plugin_restored : '',
			'ref'             => is_string( $ref ) && 1 === preg_match( self::REF_PATTERN, $ref ) ? $ref : '',
		];
	}

	/**
	 * Keeps the pages that are well formed: an id of the expected shape and an http(s) address of at most 300 characters.
	 *
	 * A page that does not fit is dropped, never cut: a cut address would be another page.
	 *
	 * @param mixed $targets Stored pages.
	 *
	 * @return array<int, array{id: string, url: string}>
	 */
	private function clean_targets( $targets ): array {
		$clean = [];

		foreach ( is_array( $targets ) ? $targets : [] as $target ) {
			if ( ! $this->is_clean_target( $target ) ) {
				continue;
			}

			$clean[] = [
				'id'  => $target['id'],
				'url' => $target['url'],
			];
		}

		return array_slice( $clean, 0, TargetSelector::HARD_LIMIT );
	}

	/**
	 * Tells whether a stored page is well formed: an id of the expected shape and an http(s) address of at most 300 characters.
	 *
	 * @param mixed $target Stored page.
	 *
	 * @return bool
	 */
	private function is_clean_target( $target ): bool {
		if ( ! is_array( $target ) || ! isset( $target['id'], $target['url'] ) || ! is_string( $target['id'] ) || ! is_string( $target['url'] ) ) {
			return false;
		}

		$parts = wp_parse_url( $target['url'] );

		return 1 === preg_match( TargetSelector::ID_PATTERN, $target['id'] )
			&& strlen( $target['url'] ) <= PageResolver::MAX_URL_LENGTH
			&& is_array( $parts )
			&& in_array( $parts['scheme'] ?? '', [ 'http', 'https' ], true )
			&& ! empty( $parts['host'] );
	}

	/**
	 * Builds an empty job record.
	 *
	 * @return array
	 */
	private function blank(): array {
		return $this->clean_job( [ 'state' => self::RUNNING ] );
	}

	/**
	 * Drops an option from the object cache, so the next read goes to the database.
	 *
	 * @param string $name Option name.
	 *
	 * @return void
	 */
	private function forget_cache( string $name ): void {
		wp_cache_delete( $name, 'options' );
		wp_cache_delete( 'notoptions', 'options' );
	}
}
