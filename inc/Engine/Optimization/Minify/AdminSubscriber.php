<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Optimization\Minify;

use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Event_Management\Subscriber_Interface;

class AdminSubscriber implements Subscriber_Interface {
	/**
	 * WP Rocket Options
	 *
	 * @var Options_Data
	 */
	private $options;

	/**
	 * Instantiate the class
	 *
	 * @param Options_Data $options WP Rocket Options Instance.
	 */
	public function __construct( Options_Data $options ) {
		$this->options = $options;
	}

	/**
	 * Return an array of events that this subscriber wants to listen to.
	 *
	 * @return array
	 */
	public static function get_subscribed_events() {
		return [
			'switch_theme'             => 'clean_minify_all',
			'wp_rocket_upgrade'        => [ 'clean_minify_on_update', 10, 2 ],
			'rocket_meta_boxes_fields' => [ 'add_meta_box', 4 ],
		];
	}

	/**
	 * Delete all minified cache files
	 *
	 * @return void
	 */
	public function clean_minify_all() {
		// Bail out if minify_js or minify_css is not enabled.
		if (
			! (bool) $this->options->get( 'minify_js', 0 )
			&&
			! (bool) $this->options->get( 'minify_css', 0 )
		) {
			return;
		}

		// Delete all minify cache files.
		rocket_clean_minify();
	}

	/**
	 * Delete all minified cache files when updating from a version before 3.24.5
	 *
	 * @param string $new_version New plugin version.
	 * @param string $old_version Previous plugin version.
	 *
	 * @return void
	 *
	 * @SuppressWarnings("PHPMD.UnusedFormalParameter")
	 */
	public function clean_minify_on_update( $new_version, $old_version ) {
		if ( empty( $old_version ) || version_compare( $old_version, '3.24.5', '>=' ) ) {
			return;
		}

		rocket_clean_minify();
	}

	/**
	 * Add the field to the WP Rocket metabox on the post edit page.
	 *
	 * @param string[] $fields Metaboxes fields.
	 *
	 * @return string[]
	 */
	public function add_meta_box( array $fields ) {
		$fields['minify_js'] = __( 'Minify/combine JavaScript', 'rocket' );
		return $fields;
	}
}
