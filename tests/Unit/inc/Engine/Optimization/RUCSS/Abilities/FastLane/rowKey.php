<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\Optimization\RUCSS\Abilities\FastLane;

/**
 * Test class covering the row URL \WP_Rocket\Engine\Optimization\RUCSS\Abilities\FastLane::execute builds,
 * which must be the one UsedCSS::treeshake() builds from the request.
 *
 * @group RUCSS
 * @group Abilities
 * @group RUCSSFastLane
 */
class Test_RowKey extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldBuildTheFrontEndRowUrl( $config, $expected ) {
		$config['input'] = [ 'urls' => [ $config['url'] ] ];

		if ( '' !== $expected['row_url'] ) {
			// A completed row with its file answers applied without a SaaS call.
			$config['rows']  = [
				[
					'url'    => $expected['row_url'],
					'status' => 'completed',
					'hash'   => 'abc',
				],
			];
			$config['files'] = [ 'abc' => 'a{color:red}' ];
		}

		$result = $this->build_fast_lane( $config )->execute( $config['input'] );

		$this->assertSame( $expected['reason'], $result['pages'][0]['reason'] );
		$this->assertSame( '' === $expected['row_url'] ? [] : [ $expected['row_url'] ], $this->row_reads );
		$this->assertSame( [], $this->requests );
	}
}
