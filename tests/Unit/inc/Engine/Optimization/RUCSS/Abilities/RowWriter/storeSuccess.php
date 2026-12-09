<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\RUCSS\Abilities\RowWriter;

use Brain\Monkey\Filters;
use Mockery;
use WP_Rocket\Engine\Optimization\RUCSS\Abilities\RowWriter;
use WP_Rocket\Engine\Optimization\RUCSS\Controller\Filesystem;
use WP_Rocket\Engine\Optimization\RUCSS\Database\Queries\UsedCSS as UsedCSS_Query;
use WP_Rocket\Engine\Optimization\RUCSS\Jobs\Manager;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\Optimization\RUCSS\Abilities\RowWriter::store_success, for its minimum
 * size rule.
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_StoreSuccess extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldApplyTheMinimumSize( $config, $expected ) {
		if ( null !== $config['filter'] ) {
			Filters\expectApplied( 'rocket_min_rucss_size' )->once()->with( RowWriter::MIN_SIZE )->andReturn( $config['filter'] );
		}

		// No row can be read or created: past the size check, the write fails.
		$query = $this->createMock( UsedCSS_Query::class );
		$query->method( 'get_row' )->willReturn( false );
		$query->method( 'create_new_job' )->willReturn( false );

		$manager = Mockery::mock( Manager::class );
		$manager->shouldNotReceive( 'validate_and_fail', 'process' );

		$writer = new RowWriter( $query, Mockery::mock( Filesystem::class ) );

		$this->assertSame(
			$expected,
			$writer->store_success(
				$manager,
				'http://example.org/page',
				false,
				[
					'code'     => 200,
					'status'   => 'completed',
					'contents' => [
						'shakedCSS'      => str_repeat( 'a', $config['size'] ),
						'shakedCSS_size' => $config['size'],
					],
				]
			)
		);
	}

	/**
	 * The default must stay the one Manager::validate_and_fail() applies to the same filter.
	 */
	public function testShouldUseTheManagerDefaultMinimumSize() {
		$manager = file_get_contents( WP_ROCKET_PLUGIN_ROOT . 'inc/Engine/Optimization/RUCSS/Jobs/Manager.php' );

		$this->assertSame( 1, preg_match( "/'rocket_min_rucss_size',\s*(\d+)\s*\)/", $manager, $matches ) );
		$this->assertSame( RowWriter::MIN_SIZE, (int) $matches[1] );
	}
}
