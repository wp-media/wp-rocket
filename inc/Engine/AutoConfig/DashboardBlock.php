<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Abstract_Render;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\DataManager;

/**
 * Dashboard block of the test: builds what the view shows and renders it.
 *
 * The block sits inside the settings form: the view has no field names, and everything goes through the REST API.
 */
class DashboardBlock extends Abstract_Render {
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
	 * Options to test.
	 *
	 * @var OptionList
	 */
	private $option_list;

	/**
	 * Constructor.
	 *
	 * @param string      $template_path Path to the templates.
	 * @param Config      $config        Config.
	 * @param JobStore    $store         Job store.
	 * @param Credentials $credentials   Credentials.
	 * @param DataManager $data_manager  Recommendations data manager.
	 * @param OptionList  $option_list   Options to test.
	 */
	public function __construct( string $template_path, Config $config, JobStore $store, Credentials $credentials, DataManager $data_manager, OptionList $option_list ) {
		parent::__construct( $template_path );

		$this->config       = $config;
		$this->store        = $store;
		$this->credentials  = $credentials;
		$this->data_manager = $data_manager;
		$this->option_list  = $option_list;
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

		// The options are read once for the whole render: the rocket_auto_config_options filter runs on each read.
		$sent = $available ? $this->option_list->get_prefill_options() : [];

		return [
			'available'     => $available,
			// A test that runs when the site stops qualifying (licence expired, a requirement gone) must stay visible and
			// cancellable: only starting a new one needs the requirements.
			'has_active'    => null !== $active,
			'unavailable'   => $available ? [] : array_values( array_filter( [ $this->config->unavailable_reason() ] ) ),
			'consent'       => $this->credentials->has_consent( get_current_user_id() ),
			'labels'        => $this->get_option_labels(),
			// An option the rocket_auto_config_options filter adds is tested: it is neither listed as coming soon nor excluded.
			'coming_soon'   => array_values( array_diff( $this->option_list->get_coming_soon_options(), $sent ) ),
			// The recommended list is read again on purpose: it is cached data and this read does not run the options filter.
			'added'         => array_values( array_diff( $sent, $available ? $this->option_list->get_recommended_options() : [] ) ),
			'excluded'      => array_values( array_diff( $this->option_list->get_excluded_options(), $sent ) ),
			'start_tip'     => $available ? $this->get_start_tip( $sent ) : '',
			'durations'     => StepMap::durations(),
			'active_job'    => $this->get_screen_job( $active, $jobs ),
			'saved'         => is_array( $last ) && JobStore::FINAL === ( $last['state'] ?? '' ) && ! empty( $last['saved'] ),
			'pending_start' => $this->get_pending_start_message( $active, $available ),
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
			'start_waiting'              => __( 'We are analyzing your site to find its recommendations. You can start the test once they are ready.', 'rocket' ),
			'start_nothing'              => __( 'There is no recommended setting to test right now. The test can start once Rocket Insights recommends one.', 'rocket' ),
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
			'setting_not_applied'        => __( 'Safe to use, not applied. Turn it on in its settings tab.', 'rocket' ),
			'save_settings'              => __( 'Save settings', 'rocket' ),
			'save_failed'                => __( 'Your settings could not be saved. Try again.', 'rocket' ),
			'reload_page'                => __( 'Reload this page before you change other settings.', 'rocket' ),
		];
	}

	/**
	 * Says why Start waits, or gives an empty string when it can start: the recommendations are still loading, or none
	 * of them can be tested.
	 *
	 * @param string[] $sent Options the test sends, read once for the render.
	 *
	 * @return string
	 */
	private function get_start_tip( array $sent ): string {
		$strings = $this->get_strings();

		if ( $this->data_manager->has_tracked_pages() && in_array( $this->data_manager->get_status(), [ 'expired', 'pending', 'loading' ], true ) ) {
			return $strings['start_waiting'];
		}

		return [] === $sent ? $strings['start_nothing'] : '';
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
			'remove_unused_css'   => __( 'Remove Unused CSS', 'rocket' ),
			'minify_css'          => __( 'Minify CSS files', 'rocket' ),
			'minify_js'           => __( 'Minify JavaScript files', 'rocket' ),
		];
	}

	/**
	 * Gives the job the Beta screen shows: the active job, or else the last job when it is over (final or abandoned)
	 * and was not saved.
	 *
	 * An active job without a service job id is left out: it cannot be followed (get_pending_start_message() covers
	 * it). A job that is over is left out once its settings are proven to be back, unless it finished; until then it
	 * keeps its warning, a start that timed out included.
	 *
	 * @param array|null $active Active job.
	 * @param array[]    $jobs   Kept jobs, oldest first.
	 *
	 * @return array|null The screen fields of the job, or null when there is none to show.
	 */
	private function get_screen_job( ?array $active, array $jobs ): ?array {
		$job = $active ?? $this->get_last_ended_job( $jobs );

		if ( null === $job || ( null !== $active && '' === (string) ( $active['id'] ?? '' ) ) ) {
			return null;
		}

		$job = JobPresenter::present( $job );

		if ( null === $active && ! $this->is_kept_on_screen( $job ) ) {
			return null;
		}

		return [
			'id'              => $job['id'],
			'state'           => $job['state'],
			'screen_state'    => $job['screen_state'],
			'screen_message'  => $job['screen_message'],
			'restore_message' => $job['restore_message'],
			'ui_steps'        => $job['ui_steps'] ?? [],
			'settings'        => $job['settings'] ?? [],
			'log_url'         => $job['log_url'],
			'saveable'        => $this->store->is_saveable( $job ),
		];
	}

	/**
	 * Gives the last kept job when it is over (final or abandoned) and was not saved.
	 *
	 * @param array[] $jobs Kept jobs, oldest first.
	 *
	 * @return array|null
	 */
	private function get_last_ended_job( array $jobs ): ?array {
		$last = end( $jobs );

		return is_array( $last ) && in_array( $last['state'] ?? '', [ JobStore::FINAL, JobStore::ABANDONED ], true ) && empty( $last['saved'] ) ? $last : null;
	}

	/**
	 * Whether a presented job that is no longer active stays on screen: a finished one, or one whose settings are not
	 * proven to be back, whose warning must stay.
	 *
	 * @param array $job Presented job.
	 *
	 * @return bool
	 */
	private function is_kept_on_screen( array $job ): bool {
		if ( StepMap::SCREEN_FINISHED === $job['screen_state'] ) {
			return true;
		}

		return ! JobStore::is_restore_proven( $job );
	}

	/**
	 * Says what to do while a job without a service job id is kept, or gives an empty string. The user who started it
	 * can press Start again to find it; the others wait until it is abandoned.
	 *
	 * @param array|null $active    Active job.
	 * @param bool       $can_start Whether Start is shown: without it, nobody is told to press it.
	 *
	 * @return string
	 */
	private function get_pending_start_message( ?array $active, bool $can_start = true ): string {
		if ( null === $active || '' !== $active['id'] || empty( $active['started'] ) ) {
			return '';
		}

		$available_at = wp_date( 'H:i', $active['started'] + JobStore::STALE_AFTER );

		if ( $can_start && (int) ( $active['user_id'] ?? 0 ) === get_current_user_id() ) {
			return sprintf(
				// translators: %s = time of day.
				__( 'The start timed out, so a test may be running. Press Start again to find it: it does not start a second test. Otherwise, Start is available to other users again at %s.', 'rocket' ),
				$available_at
			);
		}

		return sprintf(
			// translators: %s = time of day.
			__( 'The start timed out, so a test may be running. Start is available again at %s.', 'rocket' ),
			$available_at
		);
	}
}
