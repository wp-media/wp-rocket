<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\DataManager;
use WP_Rocket\Engine\Admin\RocketInsights\Recommendations\Overrides\Overrides;

/**
 * The options the test sends to the service: the recommended ones, without the ones it never tests, as the
 * rocket_auto_config_options filter lets a developer change them.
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
	 * Most options kept after the filter: the service takes 100 at most.
	 *
	 * @var int
	 */
	const HARD_LIMIT = 100;

	/**
	 * Shape of an option id: the service takes 1 to 100 characters, the plugin keeps letters, digits, `_` and `-`.
	 *
	 * @var string
	 */
	const ID_PATTERN = '/^[A-Za-z0-9_-]{1,100}$/';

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
	 * options, then changed by the rocket_auto_config_options filter. Empty when there is nothing to test.
	 * The server sends this list to the service; it never takes one from the request.
	 *
	 * @return string[]
	 */
	public function get_prefill_options(): array {
		$options = $this->get_recommended_options();

		/**
		 * Filters the options the AI auto-configuration test sends to the service.
		 *
		 * The list is the one chosen by the plugin: the recommendations the dashboard shows, after the refused options
		 * and the "Coming soon" options were removed (see rocket_auto_config_coming_soon_options). It is empty when
		 * Rocket Insights has no finished recommendations. The filter has the last word on which options are tested:
		 * the refused options are NOT removed again, so for example `remove_unused_css` can be added to test it.
		 * The developer is responsible for the options: the service answers 400 (unknown_option) and the whole test
		 * fails for any id it does not know, a typo included. `optimize_css_delivery`, `delay_js_execution_safe_mode`,
		 * `minify_concatenate_js`, `plugin_imagify` and `plugin_rocketcdn` are not in its catalog.
		 *
		 * The list is checked after the filter: an option needs a string id of letters, digits, `_` or `-` (100 at
		 * most). Other items and duplicates are dropped, the order is kept and only the first 100 options are kept.
		 * An empty or unusable result gives back the list chosen by the plugin.
		 *
		 * The launcher screen has a row for the options of the dashboard recommendations only: an option that is not
		 * one of them is tested but not listed there. An option added here that is still "Coming soon" is tested and
		 * not listed as "Coming soon" any more, and its result row is shown like the others.
		 *
		 * The filter may run more than once per request: callbacks must be fast and free of side effects.
		 *
		 * @since 3.25
		 *
		 * @param string[] $options Option names to test.
		 *
		 * @return string[]
		 */
		$filtered = wpm_apply_filters_typed( 'array', 'rocket_auto_config_options', $options );

		return $this->sanitize( $filtered, $options );
	}

	/**
	 * Lists the options the plugin chooses: the visible recommendations, without the refused and the "Coming soon" options.
	 * The rocket_auto_config_options filter is not applied.
	 *
	 * @return string[] Empty when Rocket Insights has no finished recommendations or none is left.
	 */
	public function get_recommended_options(): array {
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
	 * Checks the list returned by the filter.
	 *
	 * @param array    $filtered Filtered list.
	 * @param string[] $original List chosen by the plugin.
	 *
	 * @return string[]
	 */
	private function sanitize( array $filtered, array $original ): array {
		$options = [];

		foreach ( $filtered as $option ) {
			if ( is_string( $option ) && 1 === preg_match( self::ID_PATTERN, $option ) ) {
				$options[ $option ] = $option;
			}
		}

		if ( [] === $options ) {
			return $original;
		}

		return array_slice( array_values( $options ), 0, self::HARD_LIMIT );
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
		 * The test screen lists these options as "Coming soon". Remove an option to test it, for example to try Delay
		 * JavaScript internally: it is then no longer listed.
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
