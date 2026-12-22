<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\OptionLabels;

use Brain\Monkey\Functions;
use WP_Rocket\Engine\AutoConfig\OptionLabels;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\OptionLabels::translate_log
 *
 * The lines of the fixtures have the shape the service writes (events.ts and render.ts of the service). The ids that
 * must be named are those of the option lists of five shapes; every other line stays as it is.
 *
 * The catalog fixture (feature-catalog.json) is a pinned copy of the feature-catalog.json of the AI configurator service
 * (src/engine/feature-catalog.json). Refresh it when the service adds or renames options, so the label catalog test fails
 * for an option that has no label.
 *
 * @covers \WP_Rocket\Engine\AutoConfig\OptionLabels
 *
 * @group AutoConfig
 */
class TranslateLog extends TestCase {
	public function set_up() {
		parent::set_up();

		Functions\when( '__' )->returnArg();
	}

	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected, OptionLabels::translate_log( $config['text'] ) );
	}

	/**
	 * The ids of the catalog of the service (src/engine/feature-catalog.json) each have a label.
	 */
	public function testEveryOptionOfTheServiceCatalogShouldHaveALabel() {
		$catalog = json_decode( (string) file_get_contents( __DIR__ . '/../../../../../Fixtures/inc/Engine/AutoConfig/OptionLabels/feature-catalog.json' ), true );
		$labels  = OptionLabels::labels();
		$ids     = [];

		foreach ( $catalog['tiers'] as $tier ) {
			$ids = array_merge( $ids, $tier['options'] );
		}

		$this->assertNotEmpty( $ids );

		foreach ( $ids as $id ) {
			$this->assertArrayHasKey( $id, $labels, "No label for the option $id" );
			$this->assertNotSame( '', $labels[ $id ], "Empty label for the option $id" );
		}
	}

	public function testTheLabelsShouldBeDistinctSoTwoOptionsAreNeverConfused() {
		$labels = OptionLabels::labels();

		$this->assertCount( count( $labels ), array_unique( $labels ) );
	}

	public function testTheTextWithoutAnOptionListShouldBeReturnedAsIs() {
		$text = "2026-01-02 03:04:05 UTC  INFO   Test started · ID X\n\n";

		$this->assertSame( $text, OptionLabels::translate_log( $text ) );
		$this->assertSame( '', OptionLabels::translate_log( '' ) );
	}
}
