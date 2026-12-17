<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Optimization\RUCSS\Abilities;

use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\Abilities\AbilitiesInterface;
use WP_Rocket\Engine\AutoConfig\CallerGuard;
use WP_Rocket\Engine\Common\JobManager\JobProcessor;
use WP_Rocket\Engine\Optimization\RUCSS\Jobs\Manager;
use WP_Rocket\Engine\Tracking\TrackingTrait;

/**
 * Ability building the used CSS of a few pages now, for the AI auto-configuration.
 *
 * Each page URL is resolved to its used CSS row URL (RowUrlResolver), gets one blocking call to the synchronous
 * SaaS endpoint inside a wall-clock budget (TimeBudget), and the answer is stored by a fresh RUCSS Manager (its
 * can_process flag is per instance) exactly like the background lane does (RowWriter).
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
		'budget_too_small',
		'disabled_by_filter',
	];

	/**
	 * Page status, reason, and whether the SaaS code is reported, of each non-success SaaS outcome; any other
	 * outcome (transport error, unknown answer) is failed / saas_error with its code.
	 */
	const OUTCOMES = [
		SyncClient::SAAS_FAILED => [ self::FAILED, 'saas_error', true ],
		SyncClient::NO_CSS      => [ self::FAILED, 'no_css', true ],
		SyncClient::TIMEOUT     => [ self::PENDING, 'timeout', false ],
		SyncClient::NO_LICENCE  => [ self::FAILED, 'no_licence', true ],
		SyncClient::PAUSED      => [ self::FAILED, 'paused', false ],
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
	 * Row URL resolver.
	 *
	 * @var RowUrlResolver
	 */
	private $resolver;

	/**
	 * Time budget.
	 *
	 * @var TimeBudget
	 */
	private $budget;

	/**
	 * Used CSS row writer.
	 *
	 * @var RowWriter
	 */
	private $writer;

	/**
	 * Constructor.
	 *
	 * @param callable       $manager_factory Returns a new RUCSS Manager on each call.
	 * @param SyncClient     $client          Synchronous SaaS client.
	 * @param Options_Data   $options         Plugin options instance.
	 * @param JobProcessor   $job_processor   Job processor instance.
	 * @param CallerGuard    $caller_guard    Auto-configuration caller guard.
	 * @param RowUrlResolver $resolver        Row URL resolver.
	 * @param TimeBudget     $budget          Time budget.
	 * @param RowWriter      $writer          Used CSS row writer.
	 */
	public function __construct(
		callable $manager_factory,
		SyncClient $client,
		Options_Data $options,
		JobProcessor $job_processor,
		CallerGuard $caller_guard,
		RowUrlResolver $resolver,
		TimeBudget $budget,
		RowWriter $writer
	) {
		$this->manager_factory = $manager_factory;
		$this->client          = $client;
		$this->options         = $options;
		$this->job_processor   = $job_processor;
		$this->caller_guard    = $caller_guard;
		$this->resolver        = $resolver;
		$this->budget          = $budget;
		$this->writer          = $writer;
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
					'Builds the Remove Unused CSS result of 1 to 5 pages of this site now, one page after the other, instead of waiting for the background queue. Reserved to the WP Rocket AI auto-configuration. Batch 2 to 3 URLs per call: a call has a 38 s budget by default, starts no page once less than 12 s are left after an 8 s reserve, and answers pending / not_attempted for the pages it did not start (retrying those bills nothing). When the PHP max_execution_time caps the budget below 21 s, no build can start: every page needing one answers pending / budget_too_small without any SaaS call, while an already applied or refused page answers as usual. A URL given twice (same page) is built once and both get the same answer. The end state is idempotent, but every page sent bills one SaaS build against the licence quota, including a retry of a pending / timeout page: retry a timeout once later, or let the background flow finish it. Per page: applied (used CSS row completed and file stored; a page already applied is not rebuilt), pending (timeout, not_attempted) or failed, with a fixed reason. A built page without used CSS (no_css) or below the minimum size (css_too_small) is billed and marks a new or to-submit row failed, as the background queue does: do not retry it. Once the service answers paused or no_licence, the pages of the call still needing a build answer the same without any further request: do not retry them before the cause is fixed. applied does not mean every visitor gets the used CSS (logged-in visitors, for example).',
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

		$urls  = array_values( array_filter( (array) ( $input['urls'] ?? [] ), 'is_string' ) );
		$pages = [];
		$run   = [
			'start'       => $this->budget->now(),
			'budget'      => $this->budget->get_seconds(),
			'mobile'      => ! empty( $input['mobile'] ),
			'enabled'     => true,
			'out_of_time' => false,
			'halt'        => [],
			'answers'     => [],
		];

		$run['viable'] = $this->budget->is_viable( $run['budget'] );

		/**
		 * Filters whether the RUCSS fast lane ability builds pages.
		 *
		 * @since 3.25
		 *
		 * @param bool $enabled Whether the fast lane is enabled. Default true.
		 * @return bool
		 */
		$run['enabled'] = wpm_apply_filters_typed( 'boolean', 'rocket_rucss_fast_lane_enabled', true );

		if ( $run['enabled'] ) {
			ignore_user_abort( true );
		}

		foreach ( $urls as $index => $url ) {
			$page_start         = $this->budget->now();
			$page               = $this->answer_page( $url, $index, $run );
			$page['elapsed_ms'] = $this->budget->elapsed_ms( $page_start );
			$pages[]            = $page;
		}

		return [
			'pages'      => $pages,
			'elapsed_ms' => $this->budget->elapsed_ms( $run['start'] ),
			'budget_ms'  => $run['budget'] * 1000,
		];
	}

	/**
	 * Answers one page of the call: refused when the fast lane is off or beyond the URL cap or invalid, else
	 * processed once per row URL (a duplicate gets the answer of the first occurrence).
	 *
	 * @param string $url   Page URL as given.
	 * @param int    $index Position of the URL in the call.
	 * @param array  $run   State of the call: start, budget, viable, mobile, enabled, out_of_time, halt, answers.
	 *
	 * @return array
	 */
	private function answer_page( string $url, int $index, array &$run ): array {
		if ( ! $run['enabled'] ) {
			return $this->page( $url, self::FAILED, 'disabled_by_filter' );
		}

		if ( $index >= self::MAX_URLS ) {
			return $this->page( $url, self::FAILED, 'invalid_url' );
		}

		$resolved = $this->resolver->resolve( $url );
		$row_url  = $resolved['url'];

		if ( '' !== $resolved['reason'] ) {
			return $this->page( $url, self::FAILED, $resolved['reason'] );
		}

		if ( ! isset( $run['answers'][ $row_url ] ) ) {
			$run['answers'][ $row_url ] = $this->process_page( $url, $row_url, $run );
		}

		return array_merge( $run['answers'][ $row_url ], [ 'url' => $url ] );
	}

	/**
	 * Checks one valid page, then builds and stores its used CSS when time allows.
	 *
	 * A page needing a SaaS call is pending budget_too_small when the budget can start no page at all, and
	 * not_attempted once the time left is too short; after the first not_attempted, no later page starts. After the
	 * first SaaS answer of paused or no_licence, every later page needing a SaaS call gets that same answer without
	 * any request (run key halt: the reason and code of that first answer).
	 *
	 * @param string $url     Page URL as given.
	 * @param string $row_url Row URL of the page.
	 * @param array  $run     State of the call: start, budget, viable, mobile, enabled, out_of_time, halt, answers.
	 *
	 * @return array
	 */
	private function process_page( string $url, string $row_url, array &$run ): array {
		$mobile = $run['mobile'];

		if ( $mobile && ! $this->is_mobile_cache_enabled() ) {
			return $this->page( $url, self::FAILED, 'mobile_cache_disabled' );
		}

		/**
		 * Fresh RUCSS Manager.
		 *
		 * @var Manager $manager
		 */
		$manager = ( $this->manager_factory )();
		$reason  = $this->get_blocked_reason( $manager, $row_url );

		if ( '' !== $reason ) {
			return $this->page( $url, self::FAILED, $reason );
		}

		if ( $this->writer->is_applied( $this->writer->get_row( $row_url, $mobile ) ) ) {
			return $this->page( $url, self::APPLIED, '' );
		}

		return $this->build_page( $url, $row_url, $manager, $run );
	}

	/**
	 * Builds one page that is not applied yet: answers it without a request when the call halted or the time is
	 * short, else asks the SaaS and remembers a paused or no_licence answer for the later pages.
	 *
	 * @param string  $url     Page URL as given.
	 * @param string  $row_url Row URL of the page.
	 * @param Manager $manager Fresh RUCSS Manager.
	 * @param array   $run     State of the call: start, budget, viable, mobile, enabled, out_of_time, halt, answers.
	 *
	 * @return array
	 */
	private function build_page( string $url, string $row_url, Manager $manager, array &$run ): array {
		if ( ! empty( $run['halt'] ) ) {
			return $this->page( $url, self::FAILED, $run['halt']['reason'], $run['halt']['code'] );
		}

		if ( ! $run['viable'] ) {
			return $this->page( $url, self::PENDING, 'budget_too_small' );
		}

		$remaining = $this->budget->get_remaining( $run['start'], $run['budget'] );

		if ( $run['out_of_time'] || ! $this->budget->can_start( $remaining ) ) {
			$run['out_of_time'] = true;

			return $this->page( $url, self::PENDING, 'not_attempted' );
		}

		$result = $this->client->request( $row_url, $run['mobile'], $manager->set_request_param(), (int) floor( $remaining ) );
		$page   = $this->answer_outcome( $url, $manager, $row_url, $run['mobile'], $result );

		if ( in_array( $result['outcome'], [ SyncClient::PAUSED, SyncClient::NO_LICENCE ], true ) ) {
			$run['halt'] = [
				'reason' => $page['reason'],
				'code'   => $page['code'] ?? 0,
			];
		}

		return $page;
	}

	/**
	 * Stores the SaaS answer where the background lane would, and maps its outcome to a page status and reason.
	 *
	 * @param string  $url     Page URL as given.
	 * @param Manager $manager Fresh RUCSS Manager.
	 * @param string  $row_url Row URL.
	 * @param bool    $mobile  Whether the mobile version is built.
	 * @param array   $result  Result of SyncClient::request().
	 *
	 * @return array
	 */
	private function answer_outcome( string $url, Manager $manager, string $row_url, bool $mobile, array $result ): array {
		if ( SyncClient::SUCCESS === $result['outcome'] ) {
			$reason = $this->writer->store_success( $manager, $row_url, $mobile, $result['job_details'] );

			return $this->page( $url, '' === $reason ? self::APPLIED : self::FAILED, $reason );
		}

		if ( SyncClient::SAAS_FAILED === $result['outcome'] ) {
			$this->writer->store_failure( $manager, $row_url, $mobile, $result['job_details'] );
		}

		if ( SyncClient::NO_CSS === $result['outcome'] ) {
			$this->writer->store_no_css( $manager, $row_url, $mobile, $result['job_details'] );
		}

		list( $status, $reason, $with_code ) = self::OUTCOMES[ $result['outcome'] ] ?? [ self::FAILED, 'saas_error', true ];

		return $this->page( $url, $status, $reason, $with_code ? $result['code'] : 0 );
	}

	/**
	 * Gives the reason a valid page cannot be built now: RUCSS disabled, SaaS paused or page excluded; empty when it can.
	 *
	 * The pause is only read, never written.
	 *
	 * @param Manager $manager Fresh RUCSS Manager.
	 * @param string  $row_url Row URL.
	 *
	 * @return string
	 */
	private function get_blocked_reason( Manager $manager, string $row_url ): string {
		if ( ! $manager->is_allowed() ) {
			return 'rucss_disabled';
		}

		if ( $this->job_processor->is_paused( 'rucss' ) ) {
			return 'paused';
		}

		return $this->is_excluded( $row_url ) ? 'excluded' : '';
	}

	/**
	 * Whether the separate mobile cache is enabled, needed to build the mobile version.
	 *
	 * @return bool
	 */
	private function is_mobile_cache_enabled(): bool {
		return $this->options->get( 'cache_mobile', 0 ) && $this->options->get( 'do_caching_mobile_files', 0 );
	}

	/**
	 * Whether the page served at this URL never gets Remove Unused CSS: the post excludes it (the meta
	 * is_rocket_post_excluded_option() reads), or it is the WooCommerce cart or checkout page.
	 *
	 * Cart and checkout are never cached, so the regular lane never serves used CSS on them: building one here would
	 * be billed and reported applied, yet never show on the page.
	 *
	 * @param string $row_url Row URL.
	 *
	 * @return bool
	 */
	private function is_excluded( string $row_url ): bool {
		$post_id = url_to_postid( $row_url );

		if ( $post_id <= 0 ) {
			return false;
		}

		return $this->is_cart_or_checkout( $post_id ) || (bool) get_post_meta( $post_id, '_rocket_exclude_remove_unused_css', true );
	}

	/**
	 * Whether the post is the WooCommerce cart or checkout page; false when WooCommerce is not active.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return bool
	 */
	private function is_cart_or_checkout( int $post_id ): bool {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return false;
		}

		return in_array( $post_id, [ (int) wc_get_page_id( 'cart' ), (int) wc_get_page_id( 'checkout' ) ], true );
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
}
