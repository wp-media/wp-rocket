<?php
namespace WP_Rocket\Tests\Integration\inc\ThirdParty\Hostings\OneCom;

use WP_Rocket\Tests\Integration\TestCase;
use Brain\Monkey\Functions;

/**
 * Test class covering \WP_Rocket\ThirdParty\Hostings\OneCom::maybe_update_cdn_cname
 * @group OneCom
 */
class Test_MaybeUpdateCDNCname extends TestCase {
	private $server_backup = [];

	private $server_keys = [ 'ONECOM_CLUSTER_ID', 'ONECOM_DOMAIN_NAME', 'HTTP_HOST' ];

	public function set_up() {
		parent::set_up();

		foreach ( $this->server_keys as $key ) {
			$this->server_backup[ $key ] = array_key_exists( $key, $_SERVER ) ? [ $_SERVER[ $key ] ] : [];
		}
	}

	public function tear_down() {
		foreach ( $this->server_backup as $key => $backup ) {
			if ( $backup ) {
				$_SERVER[ $key ] = $backup[0];
			} else {
				unset( $_SERVER[ $key ] );
			}
		}

		parent::tear_down();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		if ( ! empty( $config['multisite'] ) ) {
			$this->markTestSkipped( 'Multisite is covered by the unit test; this suite runs single-site.' );
		}

        $this->constants['vcaching'] = $config['onecom_performance_plugin_enabled'];

		if ( $config['onecom_performance_plugin_enabled'] ) {
			Functions\expect( 'rest_sanitize_boolean' )
				->once()
				->andReturn( $config['oc_cdn_enabled'] );

			Functions\when( 'get_option' )
				->alias( function( $value ) use( $config ) {
					if ( 'oc_cdn_enabled' === $value ) {
						return $config['oc_cdn_enabled'];
					}
				}
				);
		}

        if ( $config['oc_cdn_enabled'] && $config['onecom_performance_plugin_enabled'] ) {
			$domain = $config['domain'] ?? null;
			$host   = array_key_exists( 'host', $config ) ? $config['host'] : $domain;

			$this->setServerVar( 'ONECOM_CLUSTER_ID', $config['cluster_id'] ?? null );
			$this->setServerVar( 'ONECOM_DOMAIN_NAME', $domain );
			$this->setServerVar( 'HTTP_HOST', $host );
        }

        $this->assertSame( 
            $expected['return'], 
            apply_filters( 'pre_get_rocket_option_cdn_cnames', $config['cname'] ) 
        );
	}

	/**
	 * Set a $_SERVER key, or remove it when the value is null.
	 */
	private function setServerVar( string $key, $value ): void {
		if ( null === $value ) {
			unset( $_SERVER[ $key ] );
			return;
		}

		$_SERVER[ $key ] = $value;
	}
}
