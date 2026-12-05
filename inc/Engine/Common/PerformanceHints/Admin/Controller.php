<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\Common\PerformanceHints\Admin;

class Controller {

	/**
	 * Array of factories
	 *
	 * @var array
	 */
	private $factories;

	/**
	 * Constructor
	 *
	 * @param array $factories Array of factories.
	 */
	public function __construct( array $factories ) {
		$this->factories = $factories;
	}

	/**
	 * Truncate performance hints optimization tables.
	 *
	 * @return void
	 */
	public function truncate_tables() {
		$this->delete_rows();
	}

	/**
	 * Deletes the rows from the table
	 *
	 * @return void
	 */
	private function delete_rows() {
		foreach ( $this->factories as $factory ) {
			if ( 0 < $factory->queries()->get_not_completed_count() ) {
				$factory->table()->remove_all_completed_rows();
				continue;
			}

			$factory->table()->truncate();
		}

		/**
		 * Fires after clearing performance hints optimization data.
		 */
		rocket_do_action_and_deprecated(
			'rocket_after_clear_performance_hints_data',
			[],
			'3.16.4',
			'rocket_after_clear_atf'
		);
	}

	/**
	 * Delete row on update Post or delete post.
	 *
	 * @param int $post_id The post ID.
	 *
	 * @return void
	 */
	public function delete_post( $post_id ) {
		if ( ! $this->is_allowed() ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( 'attachment' === get_post_type( $post_id ) ) {
			return;
		}

		$url = get_permalink( $post_id );

		// get_permalink should return false or string, but some plugins return null.
		if ( ! is_string( $url ) ) {
			return;
		}

		$this->delete_by_url( $url );
	}

	/**
	 * Deletes performance hints optimizations when updating a term
	 *
	 * @param int $term_id the term ID.
	 *
	 * @return void
	 */
	public function delete_term( $term_id ) {
		$url = get_term_link( (int) $term_id );

		if ( is_wp_error( $url ) ) {
			return;
		}

		$this->delete_by_url( $url );
	}

	/**
	 * Should allow early if true.
	 *
	 * @return bool
	 */
	private function is_allowed(): bool {
		$allowed = false;

		foreach ( $this->factories as $factory ) {
			if ( $factory->get_context()->is_allowed() ) {
				$allowed = true;
				break;
			}
		}

		return $allowed;
	}

	/**
	 * Deletes rows when triggering clean from admin
	 *
	 * @param array $clean An array containing the status and message.
	 *
	 * @return array
	 */
	public function truncate_from_admin( $clean ) {
		if ( ! $this->is_allowed() ) {
			return $clean;
		}

		if ( ! current_user_can( 'rocket_manage_options' ) ) {
			return [
				'status' => 'die',
			];
		}

		$this->delete_rows();

		return [
			'status'  => 'success',
			'message' => sprintf(
				// translators: %1$s = plugin name.
				__( '%1$s: Stored optimization data for Automatic Lazy Rendering, Critical Images, Preconnect to External Domains, and Preload Fonts has been cleared! New data will be generated as needed.', 'rocket' ),
				'<strong>WP Rocket</strong>'
			),
		];
	}

	/**
	 * Cleans rows for the current URL.
	 *
	 * @return void
	 */
	public function clean_url() {
		if ( ! current_user_can( 'rocket_manage_options' ) ) {
			wp_nonce_ays( '' );
		}

		$url = wp_get_referer();

		if ( 0 !== strpos( $url, 'http' ) ) {
			$parse_url = get_rocket_parse_url( untrailingslashit( home_url() ) );
			$url       = $parse_url['scheme'] . '://' . $parse_url['host'] . $url;
		}

		/**
		 * Fires after clearing performance hints data for specific url.
		 *
		 * @param string $url Current page URL.
		 */
		do_action( 'rocket_performance_hints_data_after_clearing', $url );

		$this->delete_by_url( $url );
	}

	/**
	 * Truncate Performance hints optimization tables on update to 3.16.1.1 and higher
	 *
	 * @param string $new_version New plugin version.
	 * @param string $old_version Old plugin version.
	 *
	 * @return void
	 */
	public function truncate_on_update( $new_version, $old_version ) {
		if ( version_compare( $old_version, '3.16.1', '>=' ) ) {
			return;
		}

		if ( ! $this->is_allowed() ) {
			return;
		}

		$this->truncate_tables();
	}

	/**
	 * Truncate performance hints optimization tables when an opted-in theme or plugin is updated
	 *
	 * Nothing is truncated by default: most updates do not change the markup the hints were measured on.
	 * Only active themes (the active theme and its parent) and active plugins reach the
	 * rocket_performance_hints_clean_on_update filter, which decides per item.
	 *
	 * @param array $hook_extra Extra data of the upgrader_process_complete action.
	 *
	 * @return void
	 */
	public function truncate_on_theme_plugin_update( $hook_extra ) {
		if ( ! $this->is_theme_or_plugin_update( $hook_extra ) ) {
			return;
		}

		$type = $hook_extra['type'];

		foreach ( $this->get_updated_items( $type, $hook_extra ) as $item ) {
			if ( ! $this->is_opted_in( $type, $item, $hook_extra ) ) {
				continue;
			}

			if ( $this->is_allowed() ) {
				$this->truncate_tables();
			}

			return;
		}
	}

	/**
	 * Checks whether an upgrader_process_complete event is an update of themes or plugins
	 *
	 * @param mixed $hook_extra Extra data of the upgrader_process_complete action.
	 *
	 * @return bool
	 */
	private function is_theme_or_plugin_update( $hook_extra ): bool {
		if ( ! is_array( $hook_extra ) || rocket_is_importing() ) {
			return false;
		}

		return 'update' === ( $hook_extra['action'] ?? '' )
			&& in_array( $hook_extra['type'] ?? '', [ 'theme', 'plugin' ], true );
	}

	/**
	 * Checks whether an updated theme or plugin is active and opted in to truncate the data
	 *
	 * @param string $type       Type of the updated item: 'theme' or 'plugin'.
	 * @param string $item       Theme slug or plugin basename.
	 * @param array  $hook_extra Extra data of the upgrader_process_complete action.
	 *
	 * @return bool
	 */
	private function is_opted_in( string $type, string $item, array $hook_extra ): bool {
		if ( ! $this->is_active_item( $type, $item ) ) {
			return false;
		}

		/**
		 * Filters whether updating an active theme or plugin truncates the Performance Hints data
		 * (Automatic Lazy Rendering, Critical Images, Preconnect to External Domains, Preload Fonts).
		 *
		 * Disabled by default. Return true for the themes and plugins whose updates change the
		 * markup of the site (above-the-fold images, fonts, external domains, lazy rendering candidates).
		 *
		 * @since 3.24.4
		 *
		 * @param bool   $truncate   True to truncate the data when this item is updated. Default false.
		 * @param string $type       Type of the updated item: 'theme' or 'plugin'.
		 * @param string $item       Theme slug (template or stylesheet directory) or plugin basename (e.g. elementor/elementor.php).
		 * @param array  $hook_extra Extra data of the upgrader_process_complete action.
		 */
		return wpm_apply_filters_typed( 'boolean', 'rocket_performance_hints_clean_on_update', false, $type, $item, $hook_extra );
	}

	/**
	 * Gets the slugs of the themes or plugins updated by an upgrader process
	 *
	 * WordPress sends the plural key for bulk updates and the singular one for a single update.
	 *
	 * @param string $type       Type of the updated items: 'theme' or 'plugin'.
	 * @param array  $hook_extra Extra data of the upgrader_process_complete action.
	 *
	 * @return array
	 */
	private function get_updated_items( string $type, array $hook_extra ): array {
		$items = array_merge(
			(array) ( $hook_extra[ $type . 's' ] ?? [] ),
			(array) ( $hook_extra[ $type ] ?? [] )
		);

		return array_values( array_unique( array_filter( $items, 'is_string' ) ) );
	}

	/**
	 * Checks whether an updated theme or plugin is currently active
	 *
	 * For themes this is the active theme and its parent, same as rocket_clean_cache_theme_update().
	 *
	 * @param string $type Type of the item: 'theme' or 'plugin'.
	 * @param string $item Theme slug or plugin basename.
	 *
	 * @return bool
	 */
	private function is_active_item( string $type, string $item ): bool {
		if ( 'plugin' === $type ) {
			return rocket_is_plugin_active( $item );
		}

		$current_theme = wp_get_theme();

		return in_array( $item, [ $current_theme->get_template(), $current_theme->get_stylesheet() ], true );
	}

	/**
	 * Deletes row by url from table.
	 *
	 * @param string $url Url to delete.
	 * @return void
	 */
	private function delete_by_url( string $url ) {
		foreach ( $this->factories as $factory ) {
			$factory->queries()->delete_by_url( untrailingslashit( $url ) );
		}
	}

	/**
	 * Clean performance hints when changing the logo.
	 *
	 * @param mixed $value The new value of the theme modification.
	 * @param mixed $old_value The old value of the theme modification.
	 *
	 * @return mixed
	 */
	public function clean_on_logo_change( $value, $old_value ) {
		if ( ! $this->is_allowed() ) {
			return $value;
		}

		if ( $value === $old_value ) {
			return $value;
		}

		$this->truncate_tables();

		return $value;
	}
}
