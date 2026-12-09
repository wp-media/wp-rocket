<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Abstract_Render;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\DataManager;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Overrides\Overrides;

/**
 * Dashboard block of the test: builds what the view shows and renders it.
 *
 * The block sits inside the settings form: the view has no field names, and everything goes through the REST API.
 */
class DashboardBlock extends Abstract_Render {
	/**
	 * Options left out of the prefilled list: the ones the service refuses, and the ones not offered for now.
	 */
	const REFUSED_OPTIONS = [
		// Refused by the service.
		'optimize_css_delivery',
		'delay_js_execution_safe_mode',
		'minify_concatenate_js',
		// Not offered for now.
		'delay_js',
		'remove_unused_css',
		'plugin_imagify',
		'plugin_rocketcdn',
	];

	/**
	 * Config.
	 *
	 * @var Config
	 */
	private $config;

	/**
	 * Job store.
	 *
	 * @var JobStore
	 */
	private $store;

	/**
	 * Credentials.
	 *
	 * @var Credentials
	 */
	private $credentials;

	/**
	 * Recommendations data manager.
	 *
	 * @var DataManager
	 */
	private $data_manager;

	/**
	 * Recommendation overrides registry.
	 *
	 * @var Overrides
	 */
	private $overrides;

	/**
	 * Constructor.
	 *
	 * @param string      $template_path Path to the templates.
	 * @param Config      $config        Config.
	 * @param JobStore    $store         Job store.
	 * @param Credentials $credentials   Credentials.
	 * @param DataManager $data_manager  Recommendations data manager.
	 * @param Overrides   $overrides     Recommendation overrides registry.
	 */
	public function __construct( string $template_path, Config $config, JobStore $store, Credentials $credentials, DataManager $data_manager, Overrides $overrides ) {
		parent::__construct( $template_path );

		$this->config       = $config;
		$this->store        = $store;
		$this->credentials  = $credentials;
		$this->data_manager = $data_manager;
		$this->overrides    = $overrides;
	}

	/**
	 * Prints the block.
	 *
	 * @return void
	 */
	public function render(): void {
		echo $this->generate( 'partials/auto-config/dashboard-test', $this->get_data() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Dynamic content is escaped in the view.
	}

	/**
	 * Builds the data of the view.
	 *
	 * @return array
	 */
	public function get_data(): array {
		$available = $this->config->is_available();
		$active    = $this->store->active();

		return [
			'available'       => $available,
			'unavailable'     => $available ? [] : $this->get_unavailable_messages(),
			'max_pages'       => InputParser::MAX_PAGES,
			'consent'         => $this->credentials->has_consent( get_current_user_id() ),
			'options_text'    => implode( "\n", $this->get_prefill_options() ),
			'recommendations' => $this->get_recommendations_message(),
			'jobs'            => array_reverse( JobPresenter::present_all( $this->store->all() ) ),
			'pending_start'   => $this->get_pending_start_message( $active ),
		];
	}

	/**
	 * Gives the texts the script prints, translated.
	 *
	 * The placeholders (%s, %d, %1$d) are filled by the script.
	 *
	 * @return array<string, string>
	 */
	public function get_strings(): array {
		return [
			'working'              => __( 'Working...', 'rocket' ),
			'open_log'             => __( 'Open log', 'rocket' ),
			'service_not_accepted' => __( 'The service did not accept:', 'rocket' ),
			// translators: %s = step of the job.
			'step'                 => __( 'step: %s', 'rocket' ),
			// translators: %s = id of the job.
			'job_id'               => __( 'Job id: %s', 'rocket' ),
			// translators: %d = number of seconds.
			'retry_after'          => __( 'Try again in %d seconds.', 'rocket' ),
			// translators: %d = number of pages.
			'pages_homepage'       => __( 'Pages to test: %d (the homepage)', 'rocket' ),
			// translators: %1$d = number of pages, %2$d = number of extra pages.
			'pages_extra'          => __( 'Pages to test: %1$d (the homepage and %2$d extra)', 'rocket' ),
			'unexpected_answer'    => __( 'The server gave an answer that cannot be read.', 'rocket' ),
			'request_failed'       => __( 'The request failed. Check the connection and try again.', 'rocket' ),
		];
	}

	/**
	 * Lists the recommended options to prefill: the visible recommendations, without the options in REFUSED_OPTIONS.
	 *
	 * @return string[]
	 */
	public function get_prefill_options(): array {
		$data = $this->data_manager->get_recommendations();

		if ( ! is_array( $data ) ) {
			return [];
		}

		$slugs = [];

		foreach ( $this->overrides->remove_hidden( (array) ( $data['recommendations'] ?? [] ) ) as $recommendation ) {
			$slug = (string) ( $recommendation['option_slug'] ?? '' );

			if ( '' === $slug || in_array( $slug, self::REFUSED_OPTIONS, true ) ) {
				continue;
			}

			$slugs[] = $slug;
		}

		return array_values( array_unique( $slugs ) );
	}

	/**
	 * Says in plain text why the prefilled list may be empty, or gives an empty string when the recommendations are ready.
	 *
	 * @return string
	 */
	public function get_recommendations_message(): string {
		if ( ! $this->data_manager->has_tracked_pages() ) {
			return __( 'The recommendations are not available: no page is tracked by Rocket Insights yet.', 'rocket' );
		}

		switch ( $this->data_manager->get_status() ) {
			case 'completed':
				return '';
			case 'expired':
				return __( 'The recommendations are not available: they were not generated for the language of this user, or they expired.', 'rocket' );
			case 'failed':
				return __( 'The recommendations failed to load, so the options field is empty.', 'rocket' );
			default:
				return __( 'The recommendations are still loading, so the options field may be empty.', 'rocket' );
		}
	}

	/**
	 * Lists what is missing, to show instead of the Start button.
	 *
	 * @return string[]
	 */
	private function get_unavailable_messages(): array {
		$messages = $this->config->missing();

		if ( [] === $messages ) {
			$messages = [ $this->config->unavailable_reason() ];
		}

		return array_values( array_filter( $messages ) );
	}

	/**
	 * Says when Start is available again while a job without a service job id is kept, or gives an empty string.
	 *
	 * @param array|null $active Active job.
	 *
	 * @return string
	 */
	private function get_pending_start_message( ?array $active ): string {
		if ( null === $active || '' !== $active['id'] || empty( $active['started'] ) ) {
			return '';
		}

		return sprintf(
			// translators: %s = time of day.
			__( 'The start timed out, so a test may be running. Start is available again at %s.', 'rocket' ),
			wp_date( 'H:i', $active['started'] + JobStore::STALE_AFTER )
		);
	}
}
