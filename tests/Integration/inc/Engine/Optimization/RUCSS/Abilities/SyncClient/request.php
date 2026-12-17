<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Integration\inc\Engine\Optimization\RUCSS\Abilities\SyncClient;

use Mockery;
use WP_Rocket\Admin\Options;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\SyncClient;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\SyncResponseParser;
use WP_Rocket\Logger\Logger;
use WP_Rocket\Tests\Integration\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\SyncClient::request
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_Request extends TestCase {
	/**
	 * Logged contexts.
	 *
	 * @var array
	 */
	private $logged = [];

	/**
	 * Filtered SaaS URL of the current data set.
	 *
	 * @var string
	 */
	private $filtered_url = '';

	/**
	 * Licence settings of the current data set.
	 *
	 * @var array
	 */
	private $licence = [];

	public static function set_up_before_class() {
		parent::set_up_before_class();

		// Changing the permalink structure clears every SaaS table.
		self::installFresh();
	}

	public static function tear_down_after_class() {
		self::uninstallAll();

		parent::tear_down_after_class();
	}

	public function set_up() {
		parent::set_up();

		// The licence constants are defined empty in tests and win over the settings.
		add_filter( 'pre_get_rocket_option_consumer_email', [ $this, 'get_email' ] );
		add_filter( 'pre_get_rocket_option_consumer_key', [ $this, 'get_key' ] );

		$this->set_permalink_structure( '/%postname%/' );
		delete_transient( 'wp_rocket_rucss_feature_disabled' );
		delete_transient( 'wp_rocket_rucss_errors_count' );
		( new Options( 'wp_rocket_' ) )->delete( 'no_licence' );
	}

	public function tear_down() {
		remove_filter( 'rocket_saas_api_queued_url', [ $this, 'filter_url' ] );
		remove_filter( 'pre_get_rocket_option_consumer_email', [ $this, 'get_email' ] );
		remove_filter( 'pre_get_rocket_option_consumer_key', [ $this, 'get_key' ] );
		delete_transient( 'wp_rocket_rucss_feature_disabled' );
		delete_transient( 'wp_rocket_rucss_errors_count' );
		$this->set_permalink_structure( '' );

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->config['http'] = [ $config['api_url'] => $config['response'] ];
		$this->licence        = $config['settings'];

		foreach ( $config['constants'] as $name => $value ) {
			$this->constants[ $name ] = $value;
		}

		if ( isset( $config['filtered_url'] ) ) {
			$this->filtered_url = $config['filtered_url'];
			add_filter( 'rocket_saas_api_queued_url', [ $this, 'filter_url' ] );
		}

		$options_api     = new Options( 'wp_rocket_' );
		$settings_before = $options_api->get( 'settings' );

		$client = new SyncClient( new Options_Data( $config['settings'] ), new SyncResponseParser() );
		$logger = Mockery::mock( Logger::class );
		$logger->shouldReceive( 'error' )->andReturnUsing(
			function ( $message, $context ) {
				$this->logged[] = wp_json_encode( $context );
			}
		);
		$client->set_logger( $logger );

		$result = $client->request( $config['url'], $config['is_mobile'], $config['request_config'], $config['timeout'] );

		$requests = $this->get_http_requests( $config['api_url'] );

		$this->assertCount( 1, $requests, 'Exactly one request is sent.' );
		$this->assertSame( 'POST', $requests[0]['args']['method'] );
		$this->assertSame( $config['timeout'], $requests[0]['args']['timeout'] );
		$this->assertSame( 0, $requests[0]['args']['redirection'] );
		$this->assertArrayNotHasKey( 'optimization_list', $requests[0]['args']['body']['config'] );
		$this->assertArrayNotHasKey( 'force_queue', $requests[0]['args']['body']['config'] );
		$this->assertArrayNotHasKey( 'force_queue', $requests[0]['args']['body'] );

		if ( isset( $expected['body'] ) ) {
			$this->assertSame( $expected['body'], $requests[0]['args']['body'] );
		}

		$this->assertSame( $expected['outcome'], $result['outcome'] );
		$this->assertSame( $expected['code'], $result['code'] );
		$this->assertSame( $expected['job_details'], $result['job_details'] );

		$this->assertCount( $expected['logged'] ? 1 : 0, $this->logged );

		foreach ( $expected['log_contains'] ?? [] as $needle ) {
			$this->assertStringContainsString( $needle, $this->logged[0] );
		}

		foreach ( $expected['log_not_contains'] ?? [] as $needle ) {
			$this->assertStringNotContainsString( $needle, $this->logged[0] );
		}

		// The client never writes the licence, pause or error-count state the background client writes.
		$this->assertNull( $options_api->get( 'no_licence' ) );
		$this->assertSame( $settings_before, $options_api->get( 'settings' ) );
		$this->assertFalse( get_transient( 'wp_rocket_rucss_feature_disabled' ) );
		$this->assertFalse( get_transient( 'wp_rocket_rucss_errors_count' ) );
	}

	/**
	 * Licence email of the data set.
	 *
	 * @return string
	 */
	public function get_email() {
		return $this->licence['consumer_email'];
	}

	/**
	 * Licence key of the data set.
	 *
	 * @return string
	 */
	public function get_key() {
		return $this->licence['consumer_key'];
	}

	/**
	 * Replaces the SaaS URL.
	 *
	 * @return string
	 */
	public function filter_url() {
		return $this->filtered_url;
	}
}
