<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\DataManager;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Overrides\Overrides;

/**
 * The options the test sends to the service: the recommended ones, without the ones it never tests.
 */
class OptionList {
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
	 * @param DataManager $data_manager Recommendations data manager.
	 * @param Overrides   $overrides    Recommendation overrides registry.
	 */
	public function __construct( DataManager $data_manager, Overrides $overrides ) {
		$this->data_manager = $data_manager;
		$this->overrides    = $overrides;
	}

	/**
	 * Lists the options to test: the recommendations the dashboard shows, without the refused and the "Coming soon"
	 * options. Empty when Rocket Insights has no finished recommendations or none is left: there is nothing to test.
	 * The server sends this list to the service; it never takes one from the request.
	 *
	 * @return string[]
	 */
	public function get_prefill_options(): array {
		if ( ! $this->data_manager->has_tracked_pages() ) {
			return [];
		}

		$data = $this->data_manager->get_recommendations();

		if ( ! is_array( $data ) || 'completed' !== ( $data['status'] ?? '' ) ) {
			return [];
		}

		$excluded = $this->get_excluded_options();
		$slugs    = [];

		foreach ( $this->overrides->remove_hidden( (array) ( $data['recommendations'] ?? [] ) ) as $recommendation ) {
			$slug = (string) ( $recommendation['option_slug'] ?? '' );

			if ( '' === $slug || in_array( $slug, $excluded, true ) ) {
				continue;
			}

			$slugs[] = $slug;
		}

		return array_values( array_unique( $slugs ) );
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
}
