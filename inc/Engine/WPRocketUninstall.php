<?php

use WP_Rocket\Dependencies\BerlinDB\Database\Table;
use WP_Rocket\Dependencies\GroupOne\WapClient\WapClient;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\Access\Issuer;
use WP_Rocket\Engine\AutoConfig\Access\PasswordLock;
use WP_Rocket\Engine\AutoConfig\Credentials;
use WP_Rocket\Engine\AutoConfig\Token;
use WP_Rocket\Engine\Optimization\RUCSS\Database\Tables\UsedCSS;
use WP_Rocket\Engine\Preload\Database\Tables\Cache;
use WP_Rocket\Engine\Media\AboveTheFold\Database\Tables\AboveTheFold;
use WP_Rocket\Engine\Optimization\LazyRenderContent\Database\Table\LazyRenderContent;
use WP_Rocket\Engine\Media\PreloadFonts\Database\Table\PreloadFonts;
use WP_Rocket\Engine\Media\PreconnectExternalDomains\Database\Table\PreconnectExternalDomains;

/**
 * Manages the deletion of WP Rocket data and files on uninstall.
 */
class WPRocketUninstall {

	/**
	 * Path to the cache folder.
	 *
	 * @var string
	 */
	private $cache_path;

	/**
	 * Path to the config folder.
	 *
	 * @var string
	 */
	private $config_path;

	/**
	 * WP Rocket options.
	 *
	 * @var array
	 */
	private $options = [
		'wp_rocket_settings',
		'rocket_analytics_notice_displayed',
		'rocketcdn_user_token',
		'rocketcdn_process',
		'rocket_rocketcdn_forced_pause_state',
		'wp_rocket_hide_deactivation_form',
		'wp_rocket_last_base_url',
		'wp_rocket_no_licence',
		'wp_rocket_last_option_hash',
		'wp_rocket_debug',
		'wp_rocket_rocketcdn_old_url',
		'plugin_family_dismiss_promote_imagify',
		'rocket_mixpanel_optin',
		'rocketcdn_status_fetch_lock',
		'rocket_cdn_website_search_fetch_lock',
		'rocket_cdn_retry_pro_detection_attempts',
		'wp_rocket_rucss_used_css_deduped',
		'wpr_rucss_used_css_upgrade_lock',
		'rocket_auto_config_jobs',
		'rocket_auto_config_lock',
		'wp_rocket_auto_config_snapshot',
	];

	/**
	 * WP Rocket transients.
	 *
	 * @var array
	 */
	private $transients = [
		'wp_rocket_customer_data',
		'rocket_notice_missing_tags',
		'rocket_clear_cache',
		'rocket_check_key_errors',
		'rocket_send_analytics_data',
		'rocket_critical_css_generation_process_running',
		'rocket_critical_css_generation_process_complete',
		'rocket_critical_css_generation_triggered',
		'rocketcdn_status',
		'rocketcdn_pricing',
		'rocketcdn_purge_cache_response',
		'rocketcdn_purchase_tracked',
		'rocket_cloudflare_ips',
		'rocket_cloudflare_is_api_keys_valid',
		'rocket_preload_triggered',
		'rocket_preload_complete',
		'rocket_preload_complete_time',
		'rocket_preload_errors',
		'rocket_database_optimization_process',
		'rocket_database_optimization_process_complete',
		'rocket_hide_deactivation_form',
		'wpr_preload_running',
		'rocket_preload_as_tables_count',
		'wpr_dynamic_lists',
		'wpr_dynamic_lists_delayjs',
		'rocket_domain_changed',
		'wp_rocket_rucss_errors_count',
		'wp_rocket_rucss_feature_disabled',
		'wp_rocket_rocket_insights_feature_disabled',
		'wpr_dynamic_lists_incompatible_plugins',
		'rocket_divi_notice',
		'rocket_saas_processing',
		'rocket_mod_pagespeed_enabled',
		'wp_rocket_pricing',
		'wp_rocket_pricing_timeout',
		'wp_rocket_pricing_timeout_active',
		'rocket_get_refreshed_fragments_cache',
		'rocket_preload_previous_requests_durations',
		'rocket_preload_check_duration',
		'wpr_user_information_timeout_active',
		'wpr_user_information_timeout',
		'wp_rocket_licence_rejected',
		'rocket_fonts_data_collection',
		'wpr_global_score_data',
		'wp_rocket_log_file_size_check',
		'wpr_ri_recommendations',
		'rocket_cdn_website_search',
		'rocket_mixpanel_reseller_synced',
		'rocket_cdn_pro_detection_failed',
		'rocket_cdn_check_status_request_timeout',
		'rocket_cdn_check_status_request_timeout_active',
		'wpr_rucss_used_css_upgrade_retry',
		'rocket_rucss_delete_duplicate_rows_lock',
	];

	/**
	 * Prefixes of WP Rocket transients with dynamic suffixes.
	 *
	 * @var array
	 */
	private $transient_prefixes = [
		'rocket_cname_valid_',
	];

	/**
	 * WP Rocket scheduled events.
	 *
	 * @var array
	 */
	private $events = [
		'rocket_purge_time_event',
		'rocket_database_optimization_time_event',
		'rocket_cache_dir_size_check',
		'rocketcdn_check_subscription_status_event',
		'rocket_cron_deactivate_cloudflare_devmode',
		'rocket_saas_clean_rows_time_event',
		'rocket_saas_on_submit_jobs',
		'rocket_saas_pending_jobs',
		'rocket_remove_saas_failed_jobs',
		'rocket_performance_hints_cleanup',
		'action_scheduler_run_queue_rucss',
		'rocket_update_dynamic_lists',
		'rocket_preload_clean_rows_time_event',
		'rocket_preload_process_pending',
		'rocket_preload_revert_old_failed_rows',
		'rocket_cdn_create_request_timeout',
		'rocket_cdn_create_request_timeout_active',
		'rocket_cron_refresh_trial_customer_data',
		'rocket_rucss_delete_duplicate_rows',
		'rocket_auto_config_restore',
	];

	/**
	 * WP Rocket cache directories.
	 *
	 * @var array
	 */
	private $cache_dirs = [
		'wp-rocket',
		'min',
		'busting',
		'critical-css',
		'used-css',
		'fonts',
		'background-css',
	];

	/**
	 * WP Rocket Post MetaData Entries
	 *
	 * @var array
	 */
	private $post_meta = [
		'minify_css',
		'minify_js',
		'cdn',
		'lazyload',
		'lazyload_iframes',
		'async_css',
		'defer_all_js',
		'delay_js',
		'remove_unused_css',
		'lazyload_css_bg_img',
	];

	/**
	 * Tables instances
	 *
	 * @var array
	 */
	private $tables;

	/**
	 * Constructor.
	 *
	 * @param string $cache_path            Path to the cache folder.
	 * @param string $config_path           Path to the config folder.
	 * @param array  $tables Array of tables to be dropped.
	 */
	public function __construct(
		$cache_path,
		$config_path,
		$tables
	) {
		$this->cache_path  = trailingslashit( $cache_path );
		$this->config_path = $config_path;
		$this->tables      = $tables;
	}

	/**
	 * Deletes all plugin data and files on uninstall.
	 *
	 * @since 3.5.2
	 *
	 * @return void
	 */
	public function uninstall() {
		$this->uninstall_support_chat();
		$this->uninstall_auto_config();
		$this->delete_plugin_data();
		$this->delete_cache_files();
		$this->delete_config_files();

		foreach ( $this->tables as $table ) {
			$this->delete_table( $table );
		}
	}

	/**
	 * Deletes a table
	 *
	 * @param Table $table Table instance.
	 *
	 * @return void
	 */
	private function delete_table( $table ) {
		if ( $table->exists() ) {
			$table->uninstall();
		}

		if ( ! is_multisite() ) {
			return;
		}

		foreach ( get_sites( [ 'fields' => 'ids' ] ) as $site_id ) {
			switch_to_blog( $site_id );

			if ( $table->exists() ) {
				$table->uninstall();
			}

			restore_current_blog();
		}
	}

	/**
	 * Removes the AI Assistant's chat data: Application Passwords and the library's sweep event, on every site.
	 *
	 * An error in the library must not stop the rest of the uninstall.
	 *
	 * @return void
	 */
	private function uninstall_support_chat(): void {
		if ( ! class_exists( WapClient::class ) ) {
			return;
		}

		try {
			WapClient::uninstall( 'wprocket', [ 'wp-rocket-support' ] );
		} catch ( \Throwable $e ) {
			return;
		}
	}

	/**
	 * Removes the AI auto-configuration's Application Passwords and everything kept for them, on every site.
	 *
	 * The AI Assistant's passwords are not touched. An error must not stop the rest of the uninstall.
	 *
	 * @return void
	 */
	private function uninstall_auto_config(): void {
		if ( ! class_exists( AppPassword::class ) ) {
			return;
		}

		try {
			$site_ids = is_multisite() ? get_sites( [ 'fields' => 'ids' ] ) : [ get_current_blog_id() ];

			foreach ( $site_ids as $site_id ) {
				if ( is_multisite() ) {
					switch_to_blog( (int) $site_id );
				}

				$this->delete_auto_config_site_data();

				if ( is_multisite() ) {
					restore_current_blog();
				}
			}

			$this->delete_auto_config_user_data();
		} catch ( \Throwable $e ) {
			if ( is_multisite() && ms_is_switched() ) {
				restore_current_blog();
			}
		}
	}

	/**
	 * Revokes the auto-config passwords and deletes what is kept for them on the current site: the sweep event, the
	 * cached tokens and wrap key, the waits after a failure and the locks.
	 *
	 * @return void
	 */
	private function delete_auto_config_site_data(): void {
		global $wpdb;

		// Revokes through core, deletes the tracked uuid of this site and clears the sweep event.
		( new AppPassword() )->revoke_all();

		// By name first, so the object cache is cleared too: once the rows are gone, deleting a transient clears nothing.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$user_ids = $wpdb->get_col(
			$wpdb->prepare( "SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s", Credentials::USER_REF_META ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		foreach ( $user_ids as $user_id ) {
			delete_transient( Token::START_PREFIX . $user_id );
			delete_transient( Token::READ_PREFIX . $user_id );
			delete_transient( Issuer::BACKOFF_PREFIX . $user_id );
		}

		foreach ( [ Token::START_PREFIX, Token::READ_PREFIX, Issuer::WRAP_KEY_PREFIX, Issuer::BACKOFF_PREFIX ] as $prefix ) {
			$this->delete_transients_by_prefix( $prefix );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->base_prefix}options WHERE option_name LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->esc_like( PasswordLock::OPTION_PREFIX ) . '%'
			)
		);
	}

	/**
	 * Deletes the user meta of the auto-config: the tracked password of every site and the user reference.
	 *
	 * @return void
	 */
	private function delete_auto_config_user_data(): void {
		global $wpdb;

		// Found by prefix: there is one key per site on multisite.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$keys = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->esc_like( AppPassword::META_UUID ) . '%'
			)
		);

		$keys[] = Credentials::USER_REF_META;

		// Through delete_metadata() so the user meta cache is cleared too.
		foreach ( $keys as $key ) {
			delete_metadata( 'user', 0, $key, '', true );
		}
	}

	/**
	 * Deletes WP Rocket options, transients and events.
	 *
	 * @since 3.5.2
	 *
	 * @return void
	 */
	private function delete_plugin_data() {
		delete_site_transient( 'wp_rocket_update_data' );

		// Delete all user meta related to WP Rocket.
		delete_metadata( 'user', '', 'rocket_boxes', '', true );

		// Delete the per-user chat reference, network-wide on multisite.
		delete_metadata( 'user', '', 'wap_client_user_ref_wprocket', '', true );

		// Delete the consent of the AI configurator test, and the user reference the library sends with its tokens.
		delete_metadata( 'user', '', 'rocket_auto_config_consent', '', true );
		delete_metadata( 'user', '', 'wap_client_user_ref_wprocket-ai-config', '', true );

		$this->delete_support_chat_permissions();

		// Delete all post meta related to WP Rocket.
		foreach ( $this->post_meta as $post_meta ) {
			delete_post_meta_by_key( "_rocket_exclude_{$post_meta}" );
		}

		array_walk( $this->transients, 'delete_transient' );
		array_walk( $this->transient_prefixes, [ $this, 'delete_transients_by_prefix' ] );
		array_walk( $this->options, 'delete_option' );

		foreach ( $this->events as $event ) {
			if ( ! wp_next_scheduled( $event ) ) {
				continue;
			}
			wp_clear_scheduled_hook( $event );
		}
	}

	/**
	 * Deletes every user's support chat permission choices, stored by the WAP chat library.
	 *
	 * @return void
	 */
	private function delete_support_chat_permissions(): void {
		global $wpdb;

		// Found by prefix rather than listed, so rows added or removed later are cleaned up too.
		// Another product's slug starting with "wprocket_" would also match; none exists.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$keys = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
				$wpdb->esc_like( 'wap_client_permission_wprocket_' ) . '%'
			)
		);

		// Through delete_metadata() so the user meta cache is cleared too.
		foreach ( $keys as $key ) {
			delete_metadata( 'user', 0, $key, '', true );
		}
	}

	/**
	 * Deletes all transients whose names start with the given prefix.
	 *
	 * Used for transients with a dynamic suffix (e.g. rocket_cname_valid_<md5>).
	 *
	 * @param string $prefix Transient name prefix (without the _transient_ storage prefix).
	 * @return void
	 */
	private function delete_transients_by_prefix( string $prefix ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . $prefix ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . $prefix ) . '%'
			)
		);
	}

	/**
	 * Deletes all WP Rocket cache files.
	 *
	 * @since 3.5.2
	 *
	 * @return void
	 */
	private function delete_cache_files() {
		foreach ( $this->cache_dirs as $dir ) {
			$this->delete( $this->cache_path . $dir );
		}
	}

	/**
	 * Deletes all WP Rocket config files.
	 *
	 * @since 3.5.2
	 *
	 * @return void
	 */
	private function delete_config_files() {
		$this->delete( $this->config_path );
	}

	/**
	 * Recursively deletes files and directories.
	 *
	 * @since 3.5.2
	 *
	 * @param string $file Path to file or directory.
	 */
	private function delete( $file ) {
		if ( ! is_dir( $file ) ) {
			wp_delete_file( $file );
			return;
		}

		try {
			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $file, FilesystemIterator::SKIP_DOTS ),
				RecursiveIteratorIterator::CHILD_FIRST
			);
		} catch ( UnexpectedValueException $e ) {
			return;
		}

		foreach ( $iterator as $item ) {
			if ( $item->isDir() ) {
				@rmdir( $item ); //phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir

				continue;
			}

			wp_delete_file( $item );
		}

		@rmdir( $file ); //phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	}
}
