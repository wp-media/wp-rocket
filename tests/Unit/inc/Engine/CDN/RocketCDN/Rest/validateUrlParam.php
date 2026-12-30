<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\CDN\RocketCDN\Rest;

require_once WP_ROCKET_TESTS_FIXTURES_DIR . '/WP_REST_Server.php';
require_once WP_ROCKET_TESTS_FIXTURES_DIR . '/WP_REST_Controller.php';

use Brain\Monkey\Functions;
use Closure;
use Mockery;
use WP_Rocket\Admin\Options;
use WP_Rocket\Admin\Options_Data;
use WP_Rocket\Engine\CDN\Context;
use WP_Rocket\Engine\CDN\Render\Controller as RenderController;
use WP_Rocket\Engine\CDN\RocketCDN\Database\Queries\RocketCDN as RocketCDNQuery;
use WP_Rocket\Engine\CDN\RocketCDN\Rest;
use WP_Rocket\Engine\CDN\RocketCDN\SubscriptionController;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering url argument callbacks on \WP_Rocket\Engine\CDN\RocketCDN\Rest::register_routes.
 *
 * @coversNothing
 * @group  CDN
 * @group  RocketCDN
 */
class Test_ValidateUrlParam extends TestCase {

	/**
	 * Validate callback captured from the pages route registration.
	 *
	 * @var Closure|null
	 */
	private $validate_url;

	/**
	 * Sanitize callback captured from the pages route registration.
	 *
	 * @var Closure|null
	 */
	private $sanitize_url;

	/**
	 * Prepares url argument callbacks under test.
	 *
	 * @inheritDoc
	 */
	public function set_up(): void {
		parent::set_up();

		Functions\when( 'untrailingslashit' )->alias(
			static function ( $str ) {
				return rtrim( (string) $str, '/' );
			}
		);

		Functions\when( 'esc_url_raw' )->alias(
			static function ( $url ) {
				if ( ! is_string( $url ) ) {
					// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_trigger_error -- mirrors PHP 8 TypeError from core esc_url_raw().
					throw new \TypeError( 'ltrim(): Argument #1 ($string) must be of type string, array given' );
				}

				return $url;
			}
		);

		Functions\when( 'wp_http_validate_url' )->returnArg( 1 );

		$this->capture_url_argument_callbacks();
	}

	/**
	 * Registers routes and stores the url argument callbacks for assertions.
	 *
	 * @return void
	 */
	private function capture_url_argument_callbacks(): void {
		$query                   = $this->createMock( RocketCDNQuery::class );
		$options                 = Mockery::mock( Options_Data::class );
		$options_api             = Mockery::mock( Options::class );
		$render_controller       = Mockery::mock( RenderController::class );
		$context                 = Mockery::mock( Context::class );
		$subscription_controller = Mockery::mock( SubscriptionController::class );

		$rest = new Rest(
			$query,
			$options,
			$options_api,
			$render_controller,
			$context,
			$subscription_controller
		);

		Functions\when( 'register_rest_route' )->alias(
			function ( $route_namespace, $route, $endpoints ) {
				if ( 'rocketcdn/pages' !== $route ) {
					return;
				}

				foreach ( $endpoints as $endpoint ) {
					if ( isset( $endpoint['args']['url']['validate_callback'] ) ) {
						$this->validate_url = $endpoint['args']['url']['validate_callback'];
						$this->sanitize_url = $endpoint['args']['url']['sanitize_callback'];
					}
				}
			}
		);

		$rest->register_routes();

		$this->assertNotNull( $this->validate_url );
		$this->assertNotNull( $this->sanitize_url );
	}

	/**
	 * A non-string array url must fail validation without a PHP TypeError.
	 */
	public function testShouldRejectArrayUrlInValidateCallback(): void {
		$this->assertFalse( ( $this->validate_url )( [ 'https://example.com' ] ) );
	}

	/**
	 * A non-string integer url must fail validation without a PHP TypeError.
	 */
	public function testShouldRejectIntegerUrlInValidateCallback(): void {
		$this->assertFalse( ( $this->validate_url )( 12345 ) );
	}

	/**
	 * A valid string url must pass validation.
	 */
	public function testShouldAcceptValidStringUrlInValidateCallback(): void {
		$this->assertTrue( ( $this->validate_url )( 'https://example.org/about' ) );
	}

	/**
	 * Sanitizing a non-string url must not trigger a PHP TypeError.
	 */
	public function testShouldNotTypeErrorWhenSanitizingArrayUrl(): void {
		$result = ( $this->sanitize_url )( [ 'https://example.com' ] );

		$this->assertSame( '', $result );
	}
}
