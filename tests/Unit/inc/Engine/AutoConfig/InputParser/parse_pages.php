<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\InputParser;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\InputParser::parse_pages
 *
 * @group AutoConfig
 */
class ParsePages extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertParsed( $this->parser->parse_pages( $config['text'], $config['home'] ), $expected );
	}
}
