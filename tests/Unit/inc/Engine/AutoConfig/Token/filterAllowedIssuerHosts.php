<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\Token;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\Token::filter_allowed_issuer_hosts
 *
 * @group AutoConfig
 */
class FilterAllowedIssuerHosts extends TestCase {
	/**
	 * Checks the hosts the licence key may be sent to.
	 *
	 * @dataProvider configTestData
	 *
	 * @param array $config   Scenario config, with 'hosts' and 'product' given to the filter.
	 * @param array $expected Expected 'hosts'.
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->assertSame( $expected['hosts'], $this->makeToken( $config )->filter_allowed_issuer_hosts( $config['hosts'], $config['product'] ) );
	}
}
