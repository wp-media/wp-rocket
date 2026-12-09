<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Optimization\RUCSS\Abilities;

use WP_Rocket\Engine\Abilities\Context as AbilitiesContext;
use WP_Rocket\Event_Management\Subscriber_Interface;

/**
 * Registers the RUCSS abilities and their category.
 */
class Subscriber implements Subscriber_Interface {
	/**
	 * RUCSS fast lane ability.
	 *
	 * @var FastLane
	 */
	private $fast_lane;

	/**
	 * Abilities context instance.
	 *
	 * @var AbilitiesContext
	 */
	private $abilities_context;

	/**
	 * Constructor.
	 *
	 * @param FastLane         $fast_lane         RUCSS fast lane ability.
	 * @param AbilitiesContext $abilities_context Abilities context instance.
	 */
	public function __construct( FastLane $fast_lane, AbilitiesContext $abilities_context ) {
		$this->fast_lane         = $fast_lane;
		$this->abilities_context = $abilities_context;
	}

	/**
	 * Returns an array of events this subscriber wants to listen to.
	 *
	 * @return array
	 */
	public static function get_subscribed_events(): array {
		return [
			'wp_abilities_api_init'            => 'register_abilities',
			'wp_abilities_api_categories_init' => 'register_category',
		];
	}

	/**
	 * Registers the RUCSS abilities.
	 *
	 * @return void
	 */
	public function register_abilities() {
		if ( ! $this->abilities_context->is_enabled() ) {
			return;
		}

		$this->fast_lane->register();
	}

	/**
	 * Registers the WP Rocket Remove Unused CSS ability category.
	 *
	 * @return void
	 */
	public function register_category() {
		if ( ! $this->abilities_context->is_enabled() ) {
			return;
		}

		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}

		wp_register_ability_category(
			'wp-rocket-rucss',
			[
				'label'       => __( 'WP Rocket Remove Unused CSS', 'rocket' ),
				'description' => __( 'Abilities related to WP Rocket Remove Unused CSS.', 'rocket' ),
			]
		);
	}
}
