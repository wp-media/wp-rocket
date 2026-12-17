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
	 * Options never tested: the ones the service refuses, and the plugins the recommendations suggest installing.
	 */
	const REFUSED_OPTIONS = [
		// Refused by the service.
		'optimize_css_delivery',
		'delay_js_execution_safe_mode',
		'minify_concatenate_js',
		// Plugins, not options.
		'plugin_imagify',
		'plugin_rocketcdn',
	];

	/**
	 * Options shown as "Coming soon" and not tested, unless the rocket_auto_config_coming_soon_options filter removes them.
	 */
	const COMING_SOON_OPTIONS = [
		'delay_js',
		'remove_unused_css',
	];

	/**
	 * Options listed as "Coming soon" in the last step of the test. The filter and COMING_SOON_OPTIONS only decide
	 * what is left out of the test.
	 */
	const LISTED_COMING_SOON = [
		'delay_js',
	];

	/**
	 * Options tested when no recommended option is left, without the "Coming soon" ones.
	 *
	 * An empty list would make the service test every option it knows, the "Coming soon" ones included.
	 */
	const DEFAULT_OPTIONS = [
		'lazyload',
		'lazyload_iframes',
		'lazyload_youtube',
		'lazyload_css_bg_img',
		'image_dimensions',
		'host_fonts_locally',
		'auto_preload_fonts',
		'defer_all_js',
		'delay_js',
		'remove_unused_css',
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
		$jobs      = $this->store->all();
		$last      = end( $jobs );

		return [
			'available'     => $available,
			'unavailable'   => $available ? [] : array_values( array_filter( [ $this->config->unavailable_reason() ] ) ),
			'consent'       => $this->credentials->has_consent( get_current_user_id() ),
			'options'       => $this->get_prefill_options(),
			'excluded'      => $this->get_excluded_options(),
			'defaults'      => $this->get_default_options(),
			'labels'        => $this->get_option_labels(),
			'coming_soon'   => self::LISTED_COMING_SOON,
			'durations'     => StepMap::durations(),
			'active_job'    => $this->get_screen_job( $active, $jobs ),
			'saved'         => is_array( $last ) && JobStore::FINAL === ( $last['state'] ?? '' ) && ! empty( $last['saved'] ),
			'pending_start' => $this->get_pending_start_message( $active ),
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
			'service_not_accepted'       => __( 'The service did not accept:', 'rocket' ),
			// translators: %d = number of seconds.
			'retry_after'                => __( 'Try again in %d seconds.', 'rocket' ),
			'unexpected_answer'          => __( 'The server gave an answer that cannot be read.', 'rocket' ),
			'request_failed'             => __( 'The request failed. Check the connection and try again.', 'rocket' ),
			'title_running'              => __( 'Testing all recommendations', 'rocket' ),
			'title_finished'             => __( 'All recommendations have been tested', 'rocket' ),
			// translators: %s = average duration of the step, such as "~5 min".
			'step_in_progress'           => __( 'In progress (%s)', 'rocket' ),
			'step_in_progress_short'     => __( 'In progress', 'rocket' ),
			'step_skipped'               => __( 'Skipped', 'rocket' ),
			'setting_enabled'            => __( 'Safe to use', 'rocket' ),
			'setting_enabled_unverified' => __( 'Safe to use (not fully verified)', 'rocket' ),
			'setting_disabled'           => __( 'Not safe to use', 'rocket' ),
			'setting_could_not_verify'   => __( 'Could not be tested', 'rocket' ),
			'save_settings'              => __( 'Save settings', 'rocket' ),
			'save_failed'                => __( 'Your settings could not be saved. Try again.', 'rocket' ),
		];
	}

	/**
	 * Lists the options to test: the visible recommendations, or else DEFAULT_OPTIONS, without the refused and the
	 * "Coming soon" options.
	 *
	 * @return string[]
	 */
	public function get_prefill_options(): array {
		$excluded = $this->get_excluded_options();
		$defaults = $this->get_default_options();
		$data     = $this->data_manager->get_recommendations();

		if ( ! is_array( $data ) ) {
			return $defaults;
		}

		$slugs = [];

		foreach ( $this->overrides->remove_hidden( (array) ( $data['recommendations'] ?? [] ) ) as $recommendation ) {
			$slug = (string) ( $recommendation['option_slug'] ?? '' );

			if ( '' === $slug || in_array( $slug, $excluded, true ) ) {
				continue;
			}

			$slugs[] = $slug;
		}

		return [] === $slugs ? $defaults : array_values( array_unique( $slugs ) );
	}

	/**
	 * Lists the options never tested: the refused ones and the "Coming soon" ones.
	 *
	 * @return string[]
	 */
	public function get_excluded_options(): array {
		return array_values( array_unique( array_merge( self::REFUSED_OPTIONS, $this->get_coming_soon_options() ) ) );
	}

	/**
	 * Lists the options tested when no recommended option is left: DEFAULT_OPTIONS without the excluded ones.
	 *
	 * @return string[]
	 */
	public function get_default_options(): array {
		return array_values( array_diff( self::DEFAULT_OPTIONS, $this->get_excluded_options() ) );
	}

	/**
	 * Lists the options shown as "Coming soon": they are not tested.
	 *
	 * @return string[]
	 */
	public function get_coming_soon_options(): array {
		/**
		 * Filters the options shown as "Coming soon" in the AI auto-configuration test, which the test leaves out.
		 * Remove an option to test it, for example to try Delay JavaScript internally.
		 *
		 * @since 3.25
		 *
		 * @param string[] $options Option names. Default: delay_js and remove_unused_css.
		 * @return string[]
		 */
		$options = wpm_apply_filters_typed( 'array', 'rocket_auto_config_coming_soon_options', self::COMING_SOON_OPTIONS );

		return array_values( array_unique( array_filter( $options, 'is_string' ) ) );
	}

	/**
	 * Maps each option to its name, to name the tested settings: its setting name, or else the title of its recommendation.
	 *
	 * The setting name wins so a setting keeps one name, whether the recommendations are loaded or not.
	 *
	 * @return array<string, string>
	 */
	public function get_option_labels(): array {
		$labels = $this->get_default_labels();
		$data   = $this->data_manager->get_recommendations();

		if ( ! is_array( $data ) ) {
			return $labels;
		}

		foreach ( (array) ( $data['recommendations'] ?? [] ) as $recommendation ) {
			$slug  = (string) ( $recommendation['option_slug'] ?? '' );
			$title = (string) ( $recommendation['title'] ?? '' );

			if ( '' !== $slug && '' !== $title && ! isset( $labels[ $slug ] ) ) {
				$labels[ $slug ] = $title;
			}
		}

		return $labels;
	}

	/**
	 * Names the options the service tests, for when Rocket Insights has no recommendation to take the title from.
	 *
	 * @return array<string, string>
	 */
	private function get_default_labels(): array {
		return [
			'lazyload'            => __( 'LazyLoad for images', 'rocket' ),
			'lazyload_iframes'    => __( 'LazyLoad for iframes and videos', 'rocket' ),
			'lazyload_youtube'    => __( 'Replace YouTube iframe with preview image', 'rocket' ),
			'lazyload_css_bg_img' => __( 'LazyLoad for CSS background images', 'rocket' ),
			'image_dimensions'    => __( 'Add missing image dimensions', 'rocket' ),
			'host_fonts_locally'  => __( 'Self-host Google Fonts', 'rocket' ),
			'auto_preload_fonts'  => __( 'Preload fonts', 'rocket' ),
			'defer_all_js'        => __( 'Load JavaScript deferred', 'rocket' ),
			'delay_js'            => __( 'Delay JavaScript execution', 'rocket' ),
			'remove_unused_css'   => __( 'Remove unused CSS', 'rocket' ),
			'minify_css'          => __( 'Minify CSS files', 'rocket' ),
			'minify_js'           => __( 'Minify JavaScript files', 'rocket' ),
		];
	}

	/**
	/**
	 * Gives the job the Beta screen shows: the active job, or else the last job when it finished and was not saved.
	 *
	 * A job without a service job id is left out: it cannot be followed. A failed or cancelled job is left out too, so
	 * the Start button is back.
	 *
	 * @param array|null $active Active job.
	 * @param array[]    $jobs   Kept jobs, oldest first.
	 *
	 * @return array|null The screen fields of the job, or null when there is none to show.
	 */
	private function get_screen_job( ?array $active, array $jobs ): ?array {
		$job = $active;

		if ( null === $job ) {
			$last = end( $jobs );
			$job  = is_array( $last ) && JobStore::FINAL === ( $last['state'] ?? '' ) && empty( $last['saved'] ) ? $last : null;
		}

		if ( null === $job || '' === (string) ( $job['id'] ?? '' ) ) {
			return null;
		}

		$job = JobPresenter::present( $job );

		if ( null === $active && StepMap::SCREEN_FINISHED !== $job['screen_state'] ) {
			return null;
		}

		return [
			'id'             => $job['id'],
			'state'          => $job['state'],
			'screen_state'   => $job['screen_state'],
			'screen_message' => $job['screen_message'],
			'ui_steps'       => $job['ui_steps'] ?? [],
			'settings'       => $job['settings'] ?? [],
			'log_url'        => $job['log_url'],
			'saveable'       => $this->store->is_saveable( $job ),
		];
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
