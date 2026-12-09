<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Optimization\RUCSS\Abilities;

use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\Abilities\AbilitiesInterface;
use WP_Rocket\Engine\AutoConfig\CallerGuard;
use WP_Rocket\Engine\Common\JobManager\JobProcessor;
use WP_Rocket\Engine\Optimization\RUCSS\Controller\Filesystem;
use WP_Rocket\Engine\Optimization\RUCSS\Database\Queries\UsedCSS as UsedCSS_Query;
use WP_Rocket\Engine\Optimization\RUCSS\Jobs\Manager;
use WP_Rocket\Engine\Tracking\TrackingTrait;

/**
 * Ability building the used CSS of a few pages now, for the AI auto-configuration.
 *
 * Each page gets one blocking call to the synchronous SaaS endpoint, inside a wall-clock budget, and the answer is
 * stored by a fresh RUCSS Manager (its can_process flag is per instance) exactly like the background lane does:
 * validate_and_fail() then process(). Rows owned by the background lane (pending, in-progress, completed, failed)
 * are never downgraded, and a row is only created once a usable answer came back.
 *
 * On success it fires rocket_preload_unlock_url and rocket_saas_complete_job_status, as the background status
 * check does, but not rocket_saas_check_job_status_end, which marks the end of a cron batch.
 */
class FastLane implements AbilitiesInterface {
	use TrackingTrait;

	/**
	 * Ability name.
	 */
	const NAME = 'wp-rocket/rucss-fast-lane';

	/**
	 * Most URLs a call accepts.
	 */
	const MAX_URLS = 5;

	/**
	 * Time budget in seconds: default, bounds, reserve kept for the work after the last call, and the least
	 * remaining time needed to start a page.
	 */
	const DEFAULT_BUDGET = 38;
	const MIN_BUDGET     = 20;
	const MAX_BUDGET     = 55;
	const RESERVE        = 8;
	const MIN_REMAINING  = 12;

	/**
	 * SaaS codes the background lane keeps as failed instead of retrying (StrategyFactory to JobSetFail).
	 */
	const FAIL_CODES = [ 500, 422, 404, 401 ];

	/**
	 * Page statuses.
	 */
	const APPLIED = 'applied';
	const PENDING = 'pending';
	const FAILED  = 'failed';

	/**
	 * Closed list of reasons; applied pages have an empty reason.
	 */
	const REASONS = [
		'',
		'rucss_disabled',
		'paused',
		'invalid_url',
		'foreign_host',
		'plain_permalinks',
		'mobile_cache_disabled',
		'excluded',
		'no_licence',
		'saas_error',
		'no_css',
		'css_too_small',
		'write_failed',
		'timeout',
		'not_attempted',
		'disabled_by_filter',
	];

	/**
	 * Returns a new RUCSS Manager on each call.
	 *
	 * @var callable
	 */
	private $manager_factory;

	/**
	 * Synchronous SaaS client.
	 *
	 * @var SyncClient
	 */
	private $client;

	/**
	 * Plugin options instance.
	 *
	 * @var Options_Data
	 */
	private $options;

	/**
	 * Used CSS query instance.
	 *
	 * @var UsedCSS_Query
	 */
	private $query;

	/**
	 * Used CSS filesystem instance.
	 *
	 * @var Filesystem
	 */
	private $filesystem;

	/**
	 * Job processor instance.
	 *
	 * @var JobProcessor
	 */
	private $job_processor;

	/**
	 * Auto-configuration caller guard.
	 *
	 * @var CallerGuard
	 */
	private $caller_guard;

	/**
	 * Constructor.
	 *
	 * @param callable      $manager_factory Returns a new RUCSS Manager on each call.
	 * @param SyncClient    $client          Synchronous SaaS client.
	 * @param Options_Data  $options         Plugin options instance.
	 * @param UsedCSS_Query $query           Used CSS query instance.
	 * @param Filesystem    $filesystem      Used CSS filesystem instance.
	 * @param JobProcessor  $job_processor   Job processor instance.
	 * @param CallerGuard   $caller_guard    Auto-configuration caller guard.
	 */
	public function __construct(
		callable $manager_factory,
		SyncClient $client,
		Options_Data $options,
		UsedCSS_Query $query,
		Filesystem $filesystem,
		JobProcessor $job_processor,
		CallerGuard $caller_guard
	) {
		$this->manager_factory = $manager_factory;
		$this->client          = $client;
		$this->options         = $options;
		$this->query           = $query;
		$this->filesystem      = $filesystem;
		$this->job_processor   = $job_processor;
		$this->caller_guard    = $caller_guard;
	}

	/**
	 * Registers the ability.
	 *
	 * @return void
	 */
	public function register(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}

		wp_register_ability(
			self::NAME,
			[
				'label'               => __( 'Build used CSS now', 'rocket' ),
				'description'         => _x(
					'Builds the Remove Unused CSS result of 1 to 5 pages of this site now, one page after the other, instead of waiting for the background queue. Reserved to the WP Rocket AI auto-configuration. Batch 2 to 3 URLs per call: a call has a 38 s budget by default, starts no page once less than 12 s are left after an 8 s reserve, and answers pending / not_attempted for the pages it did not start (retrying those bills nothing). The end state is idempotent, but every page sent bills one SaaS build against the licence quota, including a retry of a pending / timeout page: retry a timeout once later, or let the background flow finish it. Per page: applied (used CSS row completed and file stored; a page already applied is not rebuilt), pending (timeout, not_attempted) or failed, with a fixed reason. applied does not mean every visitor gets the used CSS (logged-in visitors, for example).',
					'Ability description',
					'rocket'
				),
				'category'            => 'wp-rocket-rucss',
				'input_schema'        => [
					'type'       => 'object',
					'properties' => [
						'urls'   => [
							'type'        => 'array',
							// No "format: uri": core sanitizes it with sanitize_url() before execute(), which alters the raw value.
							'items'       => [
								'type' => 'string',
							],
							'minItems'    => 1,
							'maxItems'    => self::MAX_URLS,
							'description' => __( 'Absolute URLs of pages of this site, without query string or fragment.', 'rocket' ),
						],
						'mobile' => [
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Build the mobile version. Needs the separate mobile cache enabled.', 'rocket' ),
						],
					],
					'required'   => [ 'urls' ],
				],
				'output_schema'       => [
					'type'       => 'object',
					'properties' => [
						'pages'      => [
							'type'  => 'array',
							'items' => [
								'type'       => 'object',
								'properties' => [
									'url'        => [
										'type' => 'string',
									],
									'status'     => [
										'type' => 'string',
										'enum' => [ self::APPLIED, self::PENDING, self::FAILED ],
									],
									'reason'     => [
										'type'        => 'string',
										'enum'        => self::REASONS,
										'description' => __( 'Why the page is pending or failed; empty when applied.', 'rocket' ),
									],
									'code'       => [
										'type'        => 'integer',
										'description' => __( 'Code of the SaaS answer, when there was one.', 'rocket' ),
									],
									'elapsed_ms' => [
										'type' => 'integer',
									],
								],
							],
						],
						'elapsed_ms' => [
							'type' => 'integer',
						],
						'budget_ms'  => [
							'type' => 'integer',
						],
					],
				],
				'execute_callback'    => [ $this, 'execute' ],
				'permission_callback' => [ $this, 'check_permissions' ],
				'meta'                => [
					'mcp'          => [
						'public' => true,
					],
					'show_in_rest' => false,
					'annotations'  => [
						'readonly'    => false,
						'destructive' => false,
						'idempotent'  => true,
					],
				],
			]
		);
	}

	/**
	 * Allows only a user managing WP Rocket, authenticated with the auto-configuration Application Password.
	 *
	 * @return bool
	 */
	public function check_permissions(): bool {
		return current_user_can( 'rocket_manage_options' ) && $this->caller_guard->is_auto_config_caller();
	}

	/**
	 * Builds the used CSS of each page, one after the other, inside the time budget.
	 *
	 * @param array|null $input Ability input: urls and mobile.
	 *
	 * @return array
	 */
	public function execute( $input = null ): array {
		$this->track_event(
			'MCP Ability Executed',
			[
				'ability' => self::NAME,
				'context' => 'wp_plugin_mcp',
			]
		);

		$start  = $this->now();
		$budget = $this->get_budget();
		$urls   = array_values( array_filter( (array) ( $input['urls'] ?? [] ), 'is_string' ) );
		$mobile = ! empty( $input['mobile'] );
		$pages  = [];

		/**
		 * Filters whether the RUCSS fast lane ability builds pages.
		 *
		 * @since 3.25
		 *
		 * @param bool $enabled Whether the fast lane is enabled. Default true.
		 * @return bool
		 */
		$enabled = wpm_apply_filters_typed( 'boolean', 'rocket_rucss_fast_lane_enabled', true );

		if ( $enabled ) {
			ignore_user_abort( true );
		}

		$out_of_time = false;

		foreach ( $urls as $index => $url ) {
			$page_start = $this->now();

			if ( ! $enabled ) {
				$page = $this->page( $url, self::FAILED, 'disabled_by_filter' );
			} elseif ( $index >= self::MAX_URLS ) {
				$page = $this->page( $url, self::FAILED, 'invalid_url' );
			} else {
				$page = $this->process_page( $url, $mobile, $start, $budget, $out_of_time );
			}

			$page['elapsed_ms'] = $this->elapsed_ms( $page_start );
			$pages[]            = $page;
		}

		return [
			'pages'      => $pages,
			'elapsed_ms' => $this->elapsed_ms( $start ),
			'budget_ms'  => $budget * 1000,
		];
	}

	/**
	 * Validates one page, then builds and stores its used CSS when time allows.
	 *
	 * @param string $url         Page URL as given.
	 * @param bool   $mobile      Whether the mobile version is built.
	 * @param float  $start       Start of the call, in seconds.
	 * @param int    $budget      Time budget, in seconds.
	 * @param bool   $out_of_time Set to true once a page could not start; no page starts after it.
	 *
	 * @return array
	 */
	private function process_page( string $url, bool $mobile, float $start, int $budget, bool &$out_of_time ): array {
		$resolved = $this->resolve_row_url( $url );

		if ( '' !== $resolved['reason'] ) {
			return $this->page( $url, self::FAILED, $resolved['reason'] );
		}

		$row_url = $resolved['url'];

		if ( $mobile && ! ( $this->options->get( 'cache_mobile', 0 ) && $this->options->get( 'do_caching_mobile_files', 0 ) ) ) {
			return $this->page( $url, self::FAILED, 'mobile_cache_disabled' );
		}

		/**
		 * Fresh RUCSS Manager.
		 *
		 * @var Manager $manager
		 */
		$manager = ( $this->manager_factory )();

		if ( ! $manager->is_allowed() ) {
			return $this->page( $url, self::FAILED, 'rucss_disabled' );
		}

		if ( $this->job_processor->is_paused( 'rucss' ) ) {
			return $this->page( $url, self::FAILED, 'paused' );
		}

		if ( $this->is_excluded( $row_url ) ) {
			return $this->page( $url, self::FAILED, 'excluded' );
		}

		$row = $this->query->get_row( $row_url, $mobile, false );

		if ( $this->is_applied( $row ) ) {
			return $this->page( $url, self::APPLIED, '' );
		}

		$remaining = $budget - ( $this->now() - $start ) - self::RESERVE;

		if ( $out_of_time || $remaining < self::MIN_REMAINING ) {
			$out_of_time = true;

			return $this->page( $url, self::PENDING, 'not_attempted' );
		}

		$result = $this->client->request( $row_url, $mobile, $manager->set_request_param(), (int) floor( $remaining ) );

		switch ( $result['outcome'] ) {
			case SyncClient::SUCCESS:
				list( $status, $reason ) = $this->store_success( $manager, $row_url, $mobile, $result['job_details'] );

				return $this->page( $url, $status, $reason );
			case SyncClient::SAAS_FAILED:
				$this->store_failure( $manager, $row_url, $mobile, $result['job_details'] );

				return $this->page( $url, self::FAILED, 'saas_error', $result['code'] );
			case SyncClient::NO_CSS:
				return $this->page( $url, self::FAILED, 'no_css', $result['code'] );
			case SyncClient::TIMEOUT:
				return $this->page( $url, self::PENDING, 'timeout' );
			case SyncClient::NO_LICENCE:
				return $this->page( $url, self::FAILED, 'no_licence', $result['code'] );
			case SyncClient::PAUSED:
				return $this->page( $url, self::FAILED, 'paused' );
			default:
				return $this->page( $url, self::FAILED, 'saas_error', $result['code'] );
		}
	}

	/**
	 * Stores a successful build through the Manager, as the background status check does.
	 *
	 * @param Manager $manager     Fresh RUCSS Manager.
	 * @param string  $row_url     Row URL.
	 * @param bool    $mobile      Whether the mobile version is built.
	 * @param array   $job_details Normalised job details.
	 *
	 * @return array{0: string, 1: string} Page status and reason.
	 */
	private function store_success( Manager $manager, string $row_url, bool $mobile, array $job_details ): array {
		/**
		 * Filters the rocket min rucss css result size.
		 *
		 * @since 3.13.3
		 *
		 * @param int $min_rucss_size min size.
		 * @return int
		 */
		$min_size = wpm_apply_filters_typed( 'integer', 'rocket_min_rucss_size', 150 );

		if ( (int) $job_details['contents']['shakedCSS_size'] < $min_size ) {
			$this->store_failure( $manager, $row_url, $mobile, $job_details, true );

			return [ self::FAILED, 'css_too_small' ];
		}

		$row = $this->query->get_row( $row_url, $mobile, false );

		if ( ! is_object( $row ) ) {
			// Created in progress so the cron never submits it in between.
			$manager->add_url_to_the_queue( $row_url, $mobile, [ 'status' => 'in-progress' ] );
			$row = $this->query->get_row( $row_url, $mobile, false );
		}

		if ( ! is_object( $row ) ) {
			return [ self::FAILED, 'write_failed' ];
		}

		$manager->validate_and_fail( $job_details, $row, 'rucss' );
		$manager->process( $job_details, $row, 'rucss' );

		if ( ! $this->is_applied( $this->query->get_row( $row_url, $mobile, false ) ) ) {
			return [ self::FAILED, 'write_failed' ];
		}

		/**
		 * Unlock preload URL.
		 *
		 * @param string $url URL to unlock
		 */
		do_action( 'rocket_preload_unlock_url', $row->url );

		/**
		 * Fires after successfully processing the SaaS jobs.
		 *
		 * @param string $url Optimized Url.
		 * @param array  $job_details Result of the request to get the job status from SaaS.
		 */
		rocket_do_action_and_deprecated(
			'rocket_saas_complete_job_status',
			[ $row->url, $job_details ],
			'3.16',
			'rocket_rucss_complete_job_status'
		);

		return [ self::APPLIED, '' ];
	}

	/**
	 * Marks the row failed, only where the background lane would, and never over a row it owns.
	 *
	 * A SaaS failure is written only for the codes the background lane does not retry; a result below the minimum
	 * size always is. Only a missing row (created for it) or a to-submit row is written.
	 *
	 * @param Manager $manager     Fresh RUCSS Manager.
	 * @param string  $row_url     Row URL.
	 * @param bool    $mobile      Whether the mobile version is built.
	 * @param array   $job_details Normalised job details.
	 * @param bool    $too_small   Whether the used CSS is below the minimum size.
	 *
	 * @return void
	 */
	private function store_failure( Manager $manager, string $row_url, bool $mobile, array $job_details, bool $too_small = false ): void {
		if ( ! $too_small && ! in_array( (int) $job_details['code'], self::FAIL_CODES, true ) ) {
			return;
		}

		$row = $this->query->get_row( $row_url, $mobile, false );

		if ( ! is_object( $row ) ) {
			$manager->add_url_to_the_queue( $row_url, $mobile );
			$row = $this->query->get_row( $row_url, $mobile, false );
		}

		if ( ! is_object( $row ) || 'to-submit' !== $row->status ) {
			return;
		}

		$manager->validate_and_fail( $job_details, $row, 'rucss' );
	}

	/**
	 * Whether a row is completed and its used CSS file exists.
	 *
	 * @param object|false $row Used CSS row.
	 *
	 * @return bool
	 */
	private function is_applied( $row ): bool {
		return is_object( $row )
			&& 'completed' === $row->status
			&& ! empty( $row->hash )
			&& '' !== $this->filesystem->get_used_css( (string) $row->hash );
	}

	/**
	 * Gives the row URL of a page, as the front end builds it from the request, or the reason it is refused.
	 *
	 * The row URL is home_url() of the path relative to the home path, untrailingslashed, with the path
	 * percent-encoded the way browsers send it (UsedCSS::treeshake() reads it from the raw request).
	 *
	 * @param string $url Page URL as given.
	 *
	 * @return array{url: string, reason: string}
	 */
	private function resolve_row_url( string $url ): array {
		$parts = wp_parse_url( trim( $url ) );

		if (
			! is_array( $parts )
			|| empty( $parts['host'] )
			|| ! in_array( strtolower( $parts['scheme'] ?? '' ), [ 'http', 'https' ], true )
			|| isset( $parts['query'] )
			|| isset( $parts['fragment'] )
			|| isset( $parts['user'] )
		) {
			return $this->refused( 'invalid_url' );
		}

		if ( strtolower( $parts['host'] ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
			return $this->refused( 'foreign_host' );
		}

		$path = trim( $this->encode_path( $parts['path'] ?? '' ), '/' );

		if ( false === filter_var( $parts['scheme'] . '://' . $parts['host'] . '/' . $path, FILTER_VALIDATE_URL ) ) {
			return $this->refused( 'invalid_url' );
		}

		$home_path = trim( $this->encode_path( (string) wp_parse_url( home_url(), PHP_URL_PATH ) ), '/' );

		if ( '' !== $home_path ) {
			if ( $path !== $home_path && 0 !== strpos( $path, $home_path . '/' ) ) {
				return $this->refused( 'foreign_host' );
			}

			$path = trim( (string) substr( $path, strlen( $home_path ) ), '/' );
		}

		$row_url = untrailingslashit( home_url( $path ) );

		if ( 0 === strpos( trailingslashit( $row_url ), trailingslashit( untrailingslashit( admin_url() ) ) ) ) {
			return $this->refused( 'invalid_url' );
		}

		if ( '' !== $path && ! $this->using_permalinks() ) {
			return $this->refused( 'plain_permalinks' );
		}

		return [
			'url'    => $row_url,
			'reason' => '',
		];
	}

	/**
	 * Percent-encodes a path the way browsers send it: non-ASCII bytes, spaces and unsafe characters, with
	 * existing escapes uppercased.
	 *
	 * @param string $path URL path.
	 *
	 * @return string
	 */
	private function encode_path( string $path ): string {
		$path = (string) preg_replace_callback(
			'/%[0-9a-f]{2}/i',
			static function ( $matches ) {
				return strtoupper( $matches[0] );
			},
			$path
		);

		return (string) preg_replace_callback(
			'/[^\x21-\x7E]|["<>`{}]/',
			static function ( $matches ) {
				return sprintf( '%%%02X', ord( $matches[0] ) );
			},
			$path
		);
	}

	/**
	 * Builds a refused URL result.
	 *
	 * @param string $reason Reason.
	 *
	 * @return array{url: string, reason: string}
	 */
	private function refused( string $reason ): array {
		return [
			'url'    => '',
			'reason' => $reason,
		];
	}

	/**
	 * Whether the post served at this URL excludes Remove Unused CSS (the meta is_rocket_post_excluded_option() reads).
	 *
	 * @param string $row_url Row URL.
	 *
	 * @return bool
	 */
	private function is_excluded( string $row_url ): bool {
		$post_id = url_to_postid( $row_url );

		return $post_id > 0 && (bool) get_post_meta( $post_id, '_rocket_exclude_remove_unused_css', true );
	}

	/**
	 * Builds a page result.
	 *
	 * @param string $url    Page URL as given.
	 * @param string $status Page status.
	 * @param string $reason Reason from the closed list.
	 * @param int    $code   SaaS answer code, 0 when none.
	 *
	 * @return array
	 */
	private function page( string $url, string $status, string $reason, int $code = 0 ): array {
		$page = [
			'url'    => $url,
			'status' => $status,
			'reason' => $reason,
		];

		if ( $code > 0 ) {
			$page['code'] = $code;
		}

		return $page;
	}

	/**
	 * Gives the time budget in seconds: filtered, clamped, and capped by max_execution_time when it is set.
	 *
	 * @return int
	 */
	private function get_budget(): int {
		/**
		 * Filters the time budget of one RUCSS fast lane call, in seconds, reserve included. Clamped to 20-55.
		 *
		 * @since 3.25
		 *
		 * @param int $budget Time budget in seconds. Default 38.
		 * @return int
		 */
		$budget = wpm_apply_filters_typed( 'integer', 'rocket_rucss_fast_lane_time_budget', self::DEFAULT_BUDGET );
		$budget = max( self::MIN_BUDGET, min( self::MAX_BUDGET, $budget ) );
		$limit  = $this->get_max_execution_time();

		return $limit > 0 ? min( $budget, $limit ) : $budget;
	}

	/**
	 * Milliseconds elapsed since a time.
	 *
	 * @param float $since Time in seconds.
	 *
	 * @return int
	 */
	private function elapsed_ms( float $since ): int {
		return (int) round( ( $this->now() - $since ) * 1000 );
	}

	/**
	 * Current time in seconds.
	 *
	 * @return float
	 */
	protected function now(): float {
		return microtime( true );
	}

	/**
	 * PHP max_execution_time in seconds, 0 when unlimited.
	 *
	 * @return int
	 */
	protected function get_max_execution_time(): int {
		return (int) ini_get( 'max_execution_time' );
	}

	/**
	 * Whether pretty permalinks are used.
	 *
	 * @return bool
	 */
	protected function using_permalinks(): bool {
		global $wp_rewrite;

		return is_object( $wp_rewrite ) && $wp_rewrite->using_permalinks();
	}
}
