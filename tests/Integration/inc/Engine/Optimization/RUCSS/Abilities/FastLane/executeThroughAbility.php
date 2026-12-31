<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\Optimization\RUCSS\Abilities\FastLane;

use WP_Rocket\Admin\Options;
use WP_Application_Passwords;
use WP_Rocket\Engine\AutoConfig\Access\AppPassword;
use WP_Rocket\Tests\Integration\FilesystemTestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\FastLane::execute, called as the
 * auto-configuration service through the Abilities API, with the real Manager, table and used CSS files.
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_ExecuteThroughAbility extends FilesystemTestCase {
	protected $path_to_test_data = '/inc/Engine/Optimization/RUCSS/Abilities/FastLane/executeThroughAbility.php';

	/**
	 * Minimum WordPress version required for the Abilities API.
	 */
	private const MIN_WP_VERSION = '6.9';

	/**
	 * SaaS endpoint.
	 */
	private const API_URL = 'https://saas.wp-rocket.me/api/';

	/**
	 * Whether the race insert ran.
	 *
	 * @var bool
	 */
	private $raced = false;

	public static function set_up_before_class() {
		parent::set_up_before_class();

		// Outside set_up() so the tables are real ones; changing the permalink structure touches every SaaS table.
		self::installFresh();
	}

	public static function tear_down_after_class() {
		self::uninstallAll();

		parent::tear_down_after_class();
	}

	public function set_up() {
		global $wp_version;

		parent::set_up();

		if ( version_compare( $wp_version, self::MIN_WP_VERSION, '<' ) ) {
			$this->markTestSkipped( 'WordPress Abilities API requires WordPress ' . self::MIN_WP_VERSION . ' or higher.' );
		}

		$this->set_permalink_structure( '/%postname%/' );
		$this->truncate_rows();

		add_filter( 'pre_get_rocket_option_remove_unused_css', [ $this, 'return_one' ] );
		add_filter( 'pre_get_rocket_option_consumer_email', [ $this, 'get_email' ] );
		add_filter( 'pre_get_rocket_option_consumer_key', [ $this, 'get_key' ] );

		delete_transient( 'wp_rocket_rucss_feature_disabled' );
		( new Options( 'wp_rocket_' ) )->delete( 'no_licence' );

		$this->act_as_auto_config();
	}

	public function tear_down() {
		remove_filter( 'pre_get_rocket_option_remove_unused_css', [ $this, 'return_one' ] );
		remove_filter( 'pre_get_rocket_option_consumer_email', [ $this, 'get_email' ] );
		remove_filter( 'pre_get_rocket_option_consumer_key', [ $this, 'get_key' ] );
		delete_transient( 'wp_rocket_rucss_feature_disabled' );
		unset( $GLOBALS['wp_rest_application_password_uuid'] );
		$this->truncate_rows();
		$this->set_permalink_structure( '' );

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldBuildAndStoreAsExpected( $config, $expected ) {
		$this->config['http'] = $config['http'];

		foreach ( $config['rows'] as $row ) {
			self::addResource( $row );
		}

		if ( ! empty( $config['paused'] ) ) {
			set_transient( 'wp_rocket_rucss_feature_disabled', time() + 600, 600 );
		}

		if ( ! empty( $config['race'] ) ) {
			add_filter( 'query', [ $this, 'insert_race_winner' ] );
		}

		$urls = $config['urls'];

		if ( ! empty( $config['excluded_post'] ) ) {
			$post_id = self::factory()->post->create( [ 'post_name' => 'excluded-post' ] );
			update_post_meta( $post_id, '_rocket_exclude_remove_unused_css', 1 );
			$urls = [ get_permalink( $post_id ) ];
		}

		$unlocks   = did_action( 'rocket_preload_unlock_url' );
		$completes = did_action( 'rocket_saas_complete_job_status' );
		$settings  = ( new Options( 'wp_rocket_' ) )->get( 'settings' );

		$limit = ini_get( 'max_execution_time' );

		if ( isset( $config['max_execution_time'] ) ) {
			ini_set( 'max_execution_time', (string) $config['max_execution_time'] );
		}

		try {
			$result = wp_get_ability( 'wp-rocket/rucss-fast-lane' )->execute( [ 'urls' => $urls ] );
		} finally {
			ini_set( 'max_execution_time', (string) $limit );
		}

		remove_filter( 'query', [ $this, 'insert_race_winner' ] );

		$this->assertIsArray( $result, 'The output matches the schema.' );
		$this->assertSame( $expected['pages'], $this->page_statuses( $result['pages'] ) );
		$this->assertSame( $expected['budget_ms'] ?? 38000, $result['budget_ms'] );
		$this->assertCount( $expected['requests'], $this->get_http_requests( self::API_URL ) );

		// The timeout is the remaining budget: 38 s by default minus the 8 s reserve, minus the time already spent.
		foreach ( $this->get_http_requests( self::API_URL ) as $request ) {
			$this->assertContains( $request['args']['timeout'], $expected['timeouts'] ?? [ 28, 29, 30 ] );
		}

		foreach ( $expected['rows'] as $url => $row ) {
			$this->assert_row( $url, $row );
		}

		$this->assertSame( $expected['hooks'], did_action( 'rocket_preload_unlock_url' ) - $unlocks );
		$this->assertSame( $expected['hooks'], did_action( 'rocket_saas_complete_job_status' ) - $completes );

		if ( ! empty( $config['race'] ) ) {
			$this->assertTrue( $this->raced, 'The concurrent insert ran.' );
		}

		$this->assertNull( ( new Options( 'wp_rocket_' ) )->get( 'no_licence' ) );
		$this->assertSame( $settings, ( new Options( 'wp_rocket_' ) )->get( 'settings' ) );

		if ( empty( $config['paused'] ) ) {
			$this->assertFalse( get_transient( 'wp_rocket_rucss_feature_disabled' ), 'The pause is never written.' );
		}
	}

	/**
	 * The fast lane stores the same hash and file as the background status check does for the same answer.
	 */
	public function testShouldStoreTheSameUsedCssAsTheBackgroundLane() {
		$data       = $this->config['parity'];
		$row_url    = 'http://example.org/sample-page';
		$query      = $this->plugin_container()->get( 'rucss_used_css_query' );
		$filesystem = $this->plugin_container()->get( 'rucss_filesystem' );

		// Background lane: a pending row whose status check returns the answer.
		$this->config['http'] = [ 'https://saas.wp-rocket.me/rucss-job' => $data['background'] ];
		self::addResource(
			[
				'url'        => $row_url,
				'job_id'     => 'job-1',
				'queue_name' => 'rucssJob_EU',
				'is_mobile'  => false,
				'status'     => 'pending',
			]
		);
		do_action( 'rocket_saas_job_check_status', $row_url, false, 'rucss' );

		$background = $query->get_row( $row_url, false, false );
		$this->assertSame( 'completed', $background->status );
		$background_css = $filesystem->get_used_css( $background->hash );
		$this->assertNotSame( '', $background_css );

		$this->truncate_rows();
		$filesystem->delete_used_css( $background->hash );
		$this->assertSame( '', $filesystem->get_used_css( $background->hash ) );

		// Fast lane: the same answer from the synchronous endpoint.
		$this->config['http'] = [ self::API_URL => $data['fast_lane'] ];
		$result               = wp_get_ability( 'wp-rocket/rucss-fast-lane' )->execute( [ 'urls' => [ $row_url . '/' ] ] );

		$this->assertSame( 'applied', $result['pages'][0]['status'] );

		$fast_lane = $query->get_row( $row_url, false, false );
		$this->assertSame( $background->hash, $fast_lane->hash );
		$this->assertSame( $background_css, $filesystem->get_used_css( $fast_lane->hash ) );
	}

	/**
	 * Inserts the row of a concurrent front-end visit right before the fast lane's own insert.
	 *
	 * @param string $sql Query.
	 *
	 * @return string
	 */
	public function insert_race_winner( $sql ) {
		global $wpdb;

		$table = $wpdb->prefix . 'wpr_rucss_used_css';

		if ( $this->raced || 0 !== strpos( $sql, "INSERT INTO `{$table}`" ) ) {
			return $sql;
		}

		$this->raced = true;

		$wpdb->insert(
			$table,
			[
				'url'       => 'http://example.org/sample-page',
				'url_hash'  => md5( 'http://example.org/sample-page' ),
				'is_mobile' => 0,
				'status'    => 'to-submit',
			]
		);

		$wpdb->suppress_errors( true );

		return $sql;
	}

	/**
	 * Asserts the state of a row.
	 *
	 * @param string     $url Row URL.
	 * @param array|null $row Expected status, job id, message part and file existence; null when no row exists.
	 *
	 * @return void
	 */
	private function assert_row( string $url, $row ) {
		global $wpdb;

		$wpdb->suppress_errors( false );

		$actual = $this->plugin_container()->get( 'rucss_used_css_query' )->get_row( $url, false, false );

		if ( null === $row ) {
			$this->assertFalse( $actual, "No row for {$url}." );

			return;
		}

		$this->assertIsObject( $actual, "A row for {$url}." );
		$this->assertSame( $row['status'], $actual->status );
		$this->assertSame( 1, (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}wpr_rucss_used_css WHERE url = %s", $url ) ) );

		if ( isset( $row['job_id'] ) ) {
			$this->assertSame( $row['job_id'], $actual->job_id );
		}

		if ( isset( $row['message'] ) ) {
			$this->assertStringContainsString( $row['message'], $actual->error_message );
		}

		if ( 'completed' === $row['status'] ) {
			$css = $this->plugin_container()->get( 'rucss_filesystem' )->get_used_css( $actual->hash );

			$this->assertNotSame( '', $css, 'The used CSS file exists.' );
			$this->assertSame( md5( $css ), $actual->hash );
		}
	}

	/**
	 * Keeps only the status, reason and code of each page.
	 *
	 * @param array $pages Pages.
	 *
	 * @return array
	 */
	private function page_statuses( array $pages ): array {
		return array_map(
			static function ( $page ) {
				return trim( $page['status'] . ' ' . $page['reason'] . ' ' . ( $page['code'] ?? '' ) );
			},
			$pages
		);
	}

	/**
	 * Authenticates an administrator with the auto-configuration Application Password.
	 *
	 * @return void
	 */
	private function act_as_auto_config() {
		get_role( 'administrator' )->add_cap( 'rocket_manage_options' );

		$user_id = self::factory()->user->create( [ 'role' => 'administrator' ] );
		$created = WP_Application_Passwords::create_new_application_password(
			$user_id,
			[
				'name'   => 'WP Rocket auto-config test',
				'app_id' => AppPassword::APP_ID,
			]
		);
		$uuid    = $created[1]['uuid'];

		update_user_meta( $user_id, AppPassword::meta_key(), $uuid );
		wp_set_current_user( $user_id );

		$GLOBALS['wp_rest_application_password_uuid'] = $uuid;
	}

	/**
	 * Empties the used CSS table.
	 *
	 * @return void
	 */
	private function truncate_rows() {
		global $wpdb;

		$wpdb->query( "DELETE FROM {$wpdb->prefix}wpr_rucss_used_css" );
		wp_cache_flush();
	}

	/**
	 * Gives the plugin container.
	 *
	 * @return object
	 */
	private function plugin_container() {
		return apply_filters( 'rocket_container', null );
	}

	/**
	 * Returns 1.
	 *
	 * @return int
	 */
	public function return_one() {
		return 1;
	}

	/**
	 * Fake licence email.
	 *
	 * @return string
	 */
	public function get_email() {
		return 'test@example.org';
	}

	/**
	 * Fake licence key.
	 *
	 * @return string
	 */
	public function get_key() {
		return 'fake-key-0123456789abcdef';
	}
}
