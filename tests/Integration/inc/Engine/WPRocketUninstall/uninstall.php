<?php

namespace WP_Rocket\Tests\Integration\inc\Engine\WPRocketUninstall;

use WP_Application_Passwords;
use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordGuard;
use WP_Rocket\Dependencies\GroupOne\WapClient\AppPasswordManager;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Engine\AutoConfig\Access\Issuer;
use WP_Rocket\Engine\AutoConfig\Access\PasswordLock;
use WPRocketUninstall;
use WP_Rocket\Tests\Integration\FilesystemTestCase;

/**
 * Test class covering WPRocketUninstall::uninstall
 *
 * @group  AdminOnly
 * @group Uninstall
 * @group vfs
 */
class Test_Uninstall extends FilesystemTestCase {
	protected $path_to_test_data = '/inc/Engine/WPRocketUninstall/uninstall.php';

	private static $options = [
		'wp_rocket_settings'                => null,
		'rocket_analytics_notice_displayed' => null,
		'rocketcdn_user_token'              => null,
		'rocketcdn_process'                 => null,
		'wp_rocket_hide_deactivation_form'  => null,
		'wp_rocket_last_base_url'           => null,
		'wp_rocket_no_licence'              => null,
		'wp_rocket_last_option_hash'        => null,
		'wp_rocket_debug'                   => null,
		'rocket_mixpanel_optin'             => null,
		'wp_rocket_rucss_used_css_deduped'  => null,
		'wpr_rucss_used_css_upgrade_lock'   => null,
		'rocket_auto_config_jobs'           => null,
		'rocket_auto_config_lock'           => null,
		'wp_rocket_auto_config_snapshot'    => null,
	];

	protected static $transients = [
		'wp_rocket_customer_data'                         => null,
		'rocket_notice_missing_tags'                      => null,
		'rocket_clear_cache'                              => null,
		'rocket_check_key_errors'                         => null,
		'rocket_send_analytics_data'                      => null,
		'rocket_critical_css_generation_process_running'  => null,
		'rocket_critical_css_generation_process_complete' => null,
		'rocket_critical_css_generation_triggered'        => null,
		'rocketcdn_status'                                => null,
		'rocketcdn_pricing'                               => null,
		'rocketcdn_purge_cache_response'                  => null,
		'rocket_cloudflare_ips'                           => null,
		'rocket_cloudflare_is_api_keys_valid'             => null,
		'rocket_preload_triggered'                        => null,
		'rocket_preload_complete'                         => null,
		'rocket_preload_complete_time'                    => null,
		'rocket_preload_errors'                           => null,
		'rocket_preload_previous_requests_durations'      => null,
		'rocket_preload_check_duration'                   => null,
		'rocket_database_optimization_process'            => null,
		'rocket_database_optimization_process_complete'   => null,
		'rocket_hide_deactivation_form'                   => null,
		'wpr_preload_running'                             => null,
		'rocket_preload_as_tables_count'                  => null,
		'wpr_dynamic_lists'                               => null,
		'wpr_dynamic_lists_delayjs'                       => null,
		'rocket_domain_changed'                           => null,
		'wp_rocket_rucss_errors_count'                    => null,
		'wp_rocket_rucss_feature_disabled'                => null,
		'wp_rocket_rocket_insights_feature_disabled'      => null,
		'wpr_dynamic_lists_incompatible_plugins'          => null,
		'rocket_divi_notice'                              => null,
		'rocket_saas_processing'                          => null,
		'rocket_mod_pagespeed_enabled'                    => null,
		'wp_rocket_pricing'                               => null,
		'wp_rocket_pricing_timeout'                       => null,
		'wp_rocket_pricing_timeout_active'                => null,
		'rocket_get_refreshed_fragments_cache'            => null,
		'wpr_user_information_timeout_active'             => null,
		'wpr_user_information_timeout'                    => null,
		'wp_rocket_licence_rejected'                      => null,
		'rocket_mixpanel_reseller_synced'                 => null,
		'wpr_rucss_used_css_upgrade_retry'                => null,
		'rocket_rucss_delete_duplicate_rows_lock'         => null,
	];

	private $events = [
		'rocket_purge_time_event',
		'rocket_database_optimization_time_event',
		'rocket_cache_dir_size_check',
		'rocketcdn_check_subscription_status_event',
		'rocket_cron_deactivate_cloudflare_devmode',
		'rocket_cron_refresh_trial_customer_data',
		'rocket_rucss_delete_duplicate_rows',
		'rocket_auto_config_restore',
	];

	public static function set_up_before_class() {
		parent::set_up_before_class();

		require_once WP_ROCKET_PLUGIN_ROOT . '/inc/Engine/WPRocketUninstall.php';

		foreach ( self::getOptionNames() as $option_name ) {
			self::$options[ $option_name ] = get_option( $option_name );
		}
	}

	public static function tear_down_after_class() {
		foreach ( self::$options as $option_name => $value ) {
			if ( ! empty( $value ) ) {
				update_option( $option_name, $value );
			} else {
				delete_option( $option_name );
			}
		}

		parent::tear_down_after_class();
	}

	private static function getOptionNames() {
		return array_keys( self::$options );
	}

	private static function getTransientNames() {
		return array_keys( self::$transients );
	}

	public function set_up() {
		parent::set_up();

		foreach ( self::getOptionNames() as $option_name ) {
			add_option( $option_name, 'test' );
		}

		foreach ( self::getTransientNames() as $transient ) {
			set_transient( $transient, '', HOUR_IN_SECONDS );
		}

		foreach ( $this->events as $event ) {
			wp_schedule_event( time() + 3600, 'hourly', $event );
		}
	}

	public function tear_down() {
		foreach ( self::getOptionNames() as $option_name ) {
			delete_option( $option_name );
		}
		foreach ( self::getTransientNames() as $transient ) {
			delete_transient( $transient );
		}
		foreach ( $this->events as $event ) {
			wp_clear_scheduled_hook( $event );
		}

		delete_metadata( 'user', 0, 'wap_client_user_ref_wprocket', '', true );
		delete_metadata( 'user', 0, 'wap_client_user_ref_wprocket-ai-config', '', true );
		delete_metadata( 'user', 0, 'wap_client_user_ref_otherproduct', '', true );
		wp_clear_scheduled_hook( 'wap_client_revoke_expired_app_passwords', [ 'imagify' ] );

		remove_filter( 'wp_is_application_passwords_available', '__return_true' );
		remove_filter( 'wap_client_consent_granted', '__return_true' );

		parent::tear_down();
	}

	public function testShouldDeleteAll() {
		$cache_path          = 'vfs://public/wp-content/cache/';
		$config_path         = 'vfs://public/wp-content/wp-rocket-config/';
		$container           = apply_filters( 'rocket_container', null );
		$rucss_usedcss_table = $container->get( 'rucss_usedcss_table' );
		$preload_table       = $container->get( 'preload_caches_table' );
		$atf_table           = $container->get( 'atf_table' );
		$lrc_table           = $container->get( 'lrc_table' );
		$preload_fonts_table = $container->get( 'preload_fonts_table' );
		$preconnect_table    = $container->get( 'preconnect_external_domains_table' );
		$ri_table            = $container->get( 'ri_table' );
		$rocketcdn_table     = $container->get( 'rocketcdn_table' );

		$tables = [
			$rucss_usedcss_table,
			$preload_table,
			$atf_table,
			$lrc_table,
			$preload_fonts_table,
			$preconnect_table,
			$ri_table,
			$rocketcdn_table,
		];

		// Support chat permission choices, stored per user by the WAP chat library.
		// Key format checked against wap-client 2.6.0 (ChatWidget::permission_meta_key()).
		// manage-future isn't a row today: uninstall finds the keys by prefix, so a row added later is cleaned up too.
		$permission_keys = [
			'wap_client_permission_wprocket_read-plugin',
			'wap_client_permission_wprocket_manage-plugin',
			'wap_client_permission_wprocket_manage-site',
			'wap_client_permission_wprocket_manage-future',
		];
		$user_ids        = self::factory()->user->create_many( 2 );
		foreach ( $user_ids as $user_id ) {
			foreach ( $permission_keys as $key ) {
				update_user_meta( $user_id, $key, 'deny' );
			}
		}
		// Another product's choice is left alone.
		update_user_meta( $user_ids[0], 'wap_client_permission_rankmath_manage-plugin', 'allow' );

		$uninstall = new WPRocketUninstall(
			$cache_path,
			$config_path,
			$tables
		);

		$uninstall->uninstall();

		foreach ( self::getOptionNames() as $option_name ) {
			$this->assertFalse( get_option( $option_name ) );
		}

		foreach ( self::getTransientNames() as $transient ) {
			$this->assertFalse( get_transient( $transient ) );
		}

		foreach ( $this->events as $event ) {
			$this->assertFalse( wp_next_scheduled( $event ) );
		}

		foreach ( $user_ids as $user_id ) {
			foreach ( $permission_keys as $key ) {
				$this->assertSame( '', get_user_meta( $user_id, $key, true ), $key );
			}
		}
		$this->assertSame( 'allow', get_user_meta( $user_ids[0], 'wap_client_permission_rankmath_manage-plugin', true ) );

		$this->assertEmpty( $this->filesystem->getListing( $cache_path ) );
		$this->assertFalse( $this->filesystem->exists( $config_path ) );
	}

	/**
	 * Only the WP Rocket references (chat and AI configurator) are deleted; other products' references stay.
	 */
	public function testShouldDeleteOnlyTheWprocketUserRefMeta() {
		$user_ids = self::factory()->user->create_many( 2 );

		foreach ( $user_ids as $user_id ) {
			update_user_meta( $user_id, 'wap_client_user_ref_wprocket', str_repeat( 'a', 32 ) );
			update_user_meta( $user_id, 'wap_client_user_ref_wprocket-ai-config', str_repeat( 'c', 32 ) );
			update_user_meta( $user_id, 'wap_client_user_ref_otherproduct', str_repeat( 'b', 32 ) );
		}

		foreach ( $user_ids as $user_id ) {
			$this->assertSame( str_repeat( 'a', 32 ), get_user_meta( $user_id, 'wap_client_user_ref_wprocket', true ) );
		}

		$container = apply_filters( 'rocket_container', null );
		$uninstall = new WPRocketUninstall(
			'vfs://public/wp-content/cache/',
			'vfs://public/wp-content/wp-rocket-config/',
			[
				$container->get( 'rucss_usedcss_table' ),
				$container->get( 'preload_caches_table' ),
				$container->get( 'atf_table' ),
				$container->get( 'lrc_table' ),
				$container->get( 'preload_fonts_table' ),
				$container->get( 'preconnect_external_domains_table' ),
				$container->get( 'ri_table' ),
				$container->get( 'rocketcdn_table' ),
			]
		);

		$uninstall->uninstall();

		foreach ( $user_ids as $user_id ) {
			$this->assertSame( '', get_user_meta( $user_id, 'wap_client_user_ref_wprocket', true ) );
			$this->assertSame( '', get_user_meta( $user_id, 'wap_client_user_ref_wprocket-ai-config', true ) );
			$this->assertSame( str_repeat( 'b', 32 ), get_user_meta( $user_id, 'wap_client_user_ref_otherproduct', true ) );
		}
	}

	/**
	 * Revokes only the AI Assistant's chat passwords and clears only its expired-password sweep.
	 */
	public function testShouldRevokeTheSupportChatPasswords() {
		add_filter( 'wp_is_application_passwords_available', '__return_true' );
		add_filter( 'wap_client_consent_granted', '__return_true' );

		$user_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $user_id );
		$manager = new AppPasswordManager();

		$this->assertIsString( $manager->provision( $user_id, 'wprocket', 'WP Rocket AI Assistant' ) );
		$this->assertIsString( $manager->provision( $user_id, 'imagify', 'Other product' ) );
		$own = WP_Application_Passwords::create_new_application_password( $user_id, [ 'name' => 'Created by the user' ] );
		$this->assertIsArray( $own );

		$rocket_uuid = get_user_meta( $user_id, AppPasswordGuard::build_meta_key( 'wprocket' ), true );
		$other_uuid  = get_user_meta( $user_id, AppPasswordGuard::build_meta_key( 'imagify' ), true );
		$this->assertNotFalse( wp_next_scheduled( AppPasswordManager::EXPIRED_SWEEP_EVENT, [ 'wprocket' ] ) );

		$container = apply_filters( 'rocket_container', null );
		$uninstall = new WPRocketUninstall(
			'vfs://public/wp-content/cache/',
			'vfs://public/wp-content/wp-rocket-config/',
			[
				$container->get( 'rucss_usedcss_table' ),
				$container->get( 'preload_caches_table' ),
				$container->get( 'atf_table' ),
				$container->get( 'lrc_table' ),
				$container->get( 'preload_fonts_table' ),
				$container->get( 'preconnect_external_domains_table' ),
				$container->get( 'ri_table' ),
				$container->get( 'rocketcdn_table' ),
			]
		);

		$uninstall->uninstall();

		$this->assertNull( WP_Application_Passwords::get_user_application_password( $user_id, $rocket_uuid ) );
		$this->assertSame( '', get_user_meta( $user_id, AppPasswordGuard::build_meta_key( 'wprocket' ), true ) );
		$this->assertNotNull( WP_Application_Passwords::get_user_application_password( $user_id, $other_uuid ) );
		$this->assertNotNull( WP_Application_Passwords::get_user_application_password( $user_id, $own[1]['uuid'] ) );
		$this->assertFalse( wp_next_scheduled( AppPasswordManager::EXPIRED_SWEEP_EVENT, [ 'wprocket' ] ) );
		$this->assertNotFalse( wp_next_scheduled( AppPasswordManager::EXPIRED_SWEEP_EVENT, [ 'imagify' ] ) );
	}

	/**
	 * An error thrown by the chat library doesn't stop the rest of the uninstall.
	 */
	public function testShouldFinishTheUninstallWhenTheChatLibraryFails() {
		// The library deletes the consent user meta of every user: make that throw.
		add_filter(
			'delete_user_metadata',
			static function ( $check, $object_id, $meta_key ) {
				if ( 'wap_client_consent_wprocket' === $meta_key ) {
					throw new \RuntimeException( 'Chat library failure' );
				}

				return $check;
			},
			10,
			3
		);

		$cache_path = 'vfs://public/wp-content/cache/';
		$container  = apply_filters( 'rocket_container', null );
		$uninstall  = new WPRocketUninstall(
			$cache_path,
			'vfs://public/wp-content/wp-rocket-config/',
			[
				$container->get( 'rucss_usedcss_table' ),
				$container->get( 'preload_caches_table' ),
				$container->get( 'atf_table' ),
				$container->get( 'lrc_table' ),
				$container->get( 'preload_fonts_table' ),
				$container->get( 'preconnect_external_domains_table' ),
				$container->get( 'ri_table' ),
				$container->get( 'rocketcdn_table' ),
			]
		);

		$uninstall->uninstall();

		// Deleted by the steps that run after the chat library.
		foreach ( self::getTransientNames() as $transient ) {
			$this->assertFalse( get_transient( $transient ), $transient );
		}

		$this->assertEmpty( $this->filesystem->getListing( $cache_path ) );
	}

	/**
	 * The consent of the AI configurator test is deleted for every user; other meta stay.
	 */
	public function testShouldDeleteTheAutoConfigConsentMeta() {
		$user_ids = self::factory()->user->create_many( 2 );

		foreach ( $user_ids as $user_id ) {
			update_user_meta( $user_id, 'rocket_auto_config_consent', 1 );
			update_user_meta( $user_id, 'rocket_other_meta', 'kept' );
		}

		$container = apply_filters( 'rocket_container', null );
		$uninstall = new WPRocketUninstall(
			'vfs://public/wp-content/cache/',
			'vfs://public/wp-content/wp-rocket-config/',
			[
				$container->get( 'rucss_usedcss_table' ),
				$container->get( 'preload_caches_table' ),
				$container->get( 'atf_table' ),
				$container->get( 'lrc_table' ),
				$container->get( 'preload_fonts_table' ),
				$container->get( 'preconnect_external_domains_table' ),
				$container->get( 'ri_table' ),
				$container->get( 'rocketcdn_table' ),
			]
		);

		$uninstall->uninstall();

		foreach ( $user_ids as $user_id ) {
			$this->assertSame( '', get_user_meta( $user_id, 'rocket_auto_config_consent', true ) );
			$this->assertSame( 'kept', get_user_meta( $user_id, 'rocket_other_meta', true ) );
		}
	}

	/**
	 * Revokes the auto-config passwords and deletes everything kept for them, and leaves another product's WAP password,
	 * the user's own and the other data alone.
	 */
	public function testShouldRevokeTheAutoConfigPasswordsAndDeleteTheirData() {
		global $wpdb;

		add_filter( 'wp_is_application_passwords_available', '__return_true' );
		add_filter( 'wap_client_consent_granted', '__return_true' );

		$user_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		wp_set_current_user( $user_id );

		$auto_config = new AppPassword();
		$this->assertIsString( $auto_config->create( $user_id, 'WP Rocket auto-config test' ) );
		$this->assertIsString( ( new AppPasswordManager() )->provision( $user_id, 'imagify', 'Other product' ) );
		$own = WP_Application_Passwords::create_new_application_password( $user_id, [ 'name' => 'Created by the user' ] );

		$auto_config_uuid = get_user_meta( $user_id, AppPassword::meta_key(), true );
		$other_uuid       = get_user_meta( $user_id, AppPasswordGuard::build_meta_key( 'imagify' ), true );
		$this->assertNotFalse( wp_next_scheduled( AppPassword::SWEEP_EVENT ) );

		update_user_meta( $user_id, 'rocket_auto_config_user_ref', str_repeat( 'a', 32 ) );
		update_user_meta( $user_id, 'rocket_auto_config_password_uuid@5', 'another-site' );
		update_user_meta( $user_id, 'rocket_other_meta', 'kept' );
		set_transient( 'rocket_auto_config_token_start_' . $user_id, 'token', HOUR_IN_SECONDS );
		set_transient( 'rocket_auto_config_token_read_' . $user_id, 'token', HOUR_IN_SECONDS );
		set_transient( Issuer::WRAP_KEY_PREFIX . 'abc', [ 'key_id' => 'k' ], HOUR_IN_SECONDS );
		set_transient( Issuer::WRAP_KEY_BACKOFF_PREFIX . 'abc', [ 'until' => time() + 60 ], HOUR_IN_SECONDS );
		set_transient( Issuer::BACKOFF_PREFIX . $user_id, [ 'until' => time() + 60 ], HOUR_IN_SECONDS );
		set_transient( 'rocket_cname_valid_keep', 'a', HOUR_IN_SECONDS );
		$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->base_prefix}options (option_name, option_value, autoload) VALUES (%s, %s, 'no')", PasswordLock::option_name( $user_id ), ( time() + 60 ) . ':held' ) );

		$this->newUninstall()->uninstall();

		// The wrap key is found by prefix in the database only: drop the object cache copy a test keeps.
		wp_cache_flush();

		$this->assertNull( WP_Application_Passwords::get_user_application_password( $user_id, $auto_config_uuid ) );
		$this->assertSame( '', get_user_meta( $user_id, AppPassword::meta_key(), true ) );
		$this->assertSame( '', get_user_meta( $user_id, 'rocket_auto_config_password_uuid@5', true ) );
		$this->assertSame( '', get_user_meta( $user_id, 'rocket_auto_config_user_ref', true ) );
		$this->assertSame( 'kept', get_user_meta( $user_id, 'rocket_other_meta', true ) );
		$this->assertFalse( get_transient( 'rocket_auto_config_token_start_' . $user_id ) );
		$this->assertFalse( get_transient( 'rocket_auto_config_token_read_' . $user_id ) );
		$this->assertFalse( get_transient( Issuer::WRAP_KEY_PREFIX . 'abc' ) );
		$this->assertFalse( get_transient( Issuer::WRAP_KEY_BACKOFF_PREFIX . 'abc' ) );
		$this->assertFalse( get_transient( Issuer::BACKOFF_PREFIX . $user_id ) );
		$this->assertFalse( wp_next_scheduled( AppPassword::SWEEP_EVENT ) );
		$this->assertNull( $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->base_prefix}options WHERE option_name = %s", PasswordLock::option_name( $user_id ) ) ) );

		$this->assertNotNull( WP_Application_Passwords::get_user_application_password( $user_id, $own[1]['uuid'] ), 'the user\'s own password' );
		$this->assertNotNull( WP_Application_Passwords::get_user_application_password( $user_id, $other_uuid ), 'another product\'s password' );

		delete_user_meta( $user_id, 'rocket_other_meta' );
		delete_transient( 'rocket_cname_valid_keep' );
		wp_clear_scheduled_hook( AppPasswordManager::EXPIRED_SWEEP_EVENT, [ 'imagify' ] );
	}

	/**
	 * Builds the uninstaller with the plugin's tables.
	 *
	 * @return WPRocketUninstall
	 */
	private function newUninstall(): WPRocketUninstall {
		$container = apply_filters( 'rocket_container', null );

		return new WPRocketUninstall(
			'vfs://public/wp-content/cache/',
			'vfs://public/wp-content/wp-rocket-config/',
			[
				$container->get( 'rucss_usedcss_table' ),
				$container->get( 'preload_caches_table' ),
				$container->get( 'atf_table' ),
				$container->get( 'lrc_table' ),
				$container->get( 'preload_fonts_table' ),
				$container->get( 'preconnect_external_domains_table' ),
				$container->get( 'ri_table' ),
				$container->get( 'rocketcdn_table' ),
			]
		);
	}
}
