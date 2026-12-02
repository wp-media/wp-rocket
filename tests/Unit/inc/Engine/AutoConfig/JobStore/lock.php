<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\JobStore;

use Brain\Monkey\Functions;
use Mockery;
use WP_Rocket\Engine\AutoConfig\JobStore;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Stand-in for wpdb that does not define a global wpdb class for the other tests.
 */
class WpdbDouble {
	/**
	 * Options table name.
	 *
	 * @var string
	 */
	public $options = 'wp_options';

	public function prepare( $query, ...$args ) {}

	public function query( $query ) {}

	public function get_var( $query ) {}

	public function delete( $table, $where ) {}
}

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::lock
 * Test class covering \WP_Rocket\Engine\AutoConfig\JobStore::unlock
 *
 * @group AutoConfig
 */
class TestLock extends TestCase {
	private $wpdb;

	public function set_up() {
		parent::set_up();

		if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
			define( 'HOUR_IN_SECONDS', 3600 );
		}

		$this->wpdb    = Mockery::mock( WpdbDouble::class );
		$this->wpdb->options = 'wp_options';
		$this->wpdb->shouldReceive( 'prepare' )->andReturnUsing(
			function ( $query, ...$args ) {
				return vsprintf( str_replace( [ '%s', '%d' ], '%s', $query ), $args );
			}
		);
		$GLOBALS['wpdb'] = $this->wpdb;

		Functions\when( 'wp_cache_delete' )->justReturn( true );
	}

	public function tear_down() {
		unset( $GLOBALS['wpdb'] );

		parent::tear_down();
	}

	public function testShouldLetOneRequestThrough() {
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/INSERT IGNORE INTO `wp_options`.*rocket_auto_config_lock.*1000/s' ) )->andReturn( 1 );

		$this->assertTrue( ( new JobStore() )->lock( 1000 ) );
	}

	public function testShouldRefuseWhenTheLockIsHeldAndFresh() {
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/INSERT IGNORE/' ) )->andReturn( 0 );
		$this->wpdb->shouldReceive( 'get_var' )->once()->andReturn( '950' );

		$this->assertFalse( ( new JobStore() )->lock( 1000 ) );
	}

	public function testShouldTakeOverALockOlderThanTwoMinutes() {
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/INSERT IGNORE/' ) )->andReturn( 0 );
		$this->wpdb->shouldReceive( 'get_var' )->once()->andReturn( '800' );
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/UPDATE `wp_options` SET `option_value` = 1000 WHERE `option_name` = rocket_auto_config_lock AND `option_value` = 800/' ) )->andReturn( 1 );

		$this->assertTrue( ( new JobStore() )->lock( 1000 ) );
	}

	public function testShouldNotTakeOverWhenAnotherRequestDidFirst() {
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/INSERT IGNORE/' ) )->andReturn( 0 );
		$this->wpdb->shouldReceive( 'get_var' )->once()->andReturn( '800' );
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/UPDATE/' ) )->andReturn( 0 );

		$this->assertFalse( ( new JobStore() )->lock( 1000 ) );
	}

	public function testShouldRefuseWhenTheLockVanishedBetweenTheTwoQueries() {
		$this->wpdb->shouldReceive( 'query' )->once()->andReturn( 0 );
		$this->wpdb->shouldReceive( 'get_var' )->once()->andReturn( null );

		$this->assertFalse( ( new JobStore() )->lock( 1000 ) );
	}

	public function testShouldKeepALockOneSecondInsideTheLimit() {
		$this->wpdb->shouldReceive( 'query' )->once()->andReturn( 0 );
		$this->wpdb->shouldReceive( 'get_var' )->once()->andReturn( '881' );

		$this->assertFalse( ( new JobStore() )->lock( 1000 ) );
	}

	public function testShouldReleaseOnlyTheLockItTook() {
		$this->wpdb->shouldReceive( 'query' )->once()->andReturn( 1 );
		$this->wpdb->shouldReceive( 'delete' )->once()->with( 'wp_options', [ 'option_name' => 'rocket_auto_config_lock', 'option_value' => '1000' ] );

		$store = new JobStore();
		$store->lock( 1000 );
		$store->unlock();
	}

	public function testShouldReleaseWithTheTakenOverValue() {
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/INSERT IGNORE/' ) )->andReturn( 0 );
		$this->wpdb->shouldReceive( 'get_var' )->once()->andReturn( '800' );
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/UPDATE/' ) )->andReturn( 1 );
		$this->wpdb->shouldReceive( 'delete' )->once()->with( 'wp_options', [ 'option_name' => 'rocket_auto_config_lock', 'option_value' => '1000' ] );

		$store = new JobStore();
		$store->lock( 1000 );
		$store->unlock();
	}

	public function testShouldRemoveNothingWhenThisInstanceTookNoLock() {
		$this->wpdb->shouldReceive( 'delete' )->never();

		( new JobStore() )->unlock();
	}

	public function testAFailedSecondLockShouldKeepTheValueOfTheFirst() {
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/INSERT IGNORE.*1000/s' ) )->andReturn( 1 );
		$this->wpdb->shouldReceive( 'query' )->once()->with( Mockery::pattern( '/INSERT IGNORE.*1010/s' ) )->andReturn( 0 );
		$this->wpdb->shouldReceive( 'get_var' )->once()->andReturn( '1000' );
		$this->wpdb->shouldReceive( 'delete' )->once()->with( 'wp_options', [ 'option_name' => 'rocket_auto_config_lock', 'option_value' => '1000' ] );

		$store = new JobStore();
		$this->assertTrue( $store->lock( 1000 ) );
		$this->assertFalse( $store->lock( 1010 ) );
		$store->unlock();
	}

	public function testShouldForgetTheValueAfterReleasing() {
		$this->wpdb->shouldReceive( 'query' )->once()->andReturn( 1 );
		$this->wpdb->shouldReceive( 'delete' )->once()->with( 'wp_options', [ 'option_name' => 'rocket_auto_config_lock', 'option_value' => '1000' ] );

		$store = new JobStore();
		$store->lock( 1000 );
		$store->unlock();
		$store->unlock();
	}
}
