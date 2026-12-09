<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\RUCSS\Abilities\RowUrlResolver;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\RowUrlResolver;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\RowUrlResolver::resolve
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_Resolve extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$home = $config['home'] ?? 'http://example.org';

		Functions\when( 'home_url' )->alias(
			static function ( $path = '' ) use ( $home ) {
				return '' === $path ? $home : $home . '/' . ltrim( $path, '/' );
			}
		);
		Functions\when( 'admin_url' )->justReturn( ( $config['site_url'] ?? $home ) . '/wp-admin/' );
		Functions\when( 'rest_get_url_prefix' )->justReturn( 'wp-json' );
		Functions\when( 'wp_parse_url' )->alias(
			static function ( $url, $component = -1 ) {
				return parse_url( $url, $component );
			}
		);
		Functions\when( 'untrailingslashit' )->alias(
			static function ( $value ) {
				return rtrim( $value, '/\\' );
			}
		);
		Functions\when( 'trailingslashit' )->alias(
			static function ( $value ) {
				return rtrim( $value, '/\\' ) . '/';
			}
		);

		$resolver = Mockery::mock( RowUrlResolver::class )->makePartial()->shouldAllowMockingProtectedMethods();
		$resolver->shouldReceive( 'using_permalinks' )->andReturn( $config['using_permalinks'] ?? true );

		$this->assertSame( $expected, $resolver->resolve( $config['url'] ) );
	}
}
