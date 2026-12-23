<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CredentialsSubscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\CredentialsSubscriber::filter_allowed_issuer_hosts
 *
 * @group AutoConfig
 */
class FilterAllowedIssuerHosts extends TestCase {
	/**
	 * Passes the filter to the token and returns its answer.
	 */
	public function testShouldAnswerWithTheToken() {
		$this->token->shouldReceive( 'filter_allowed_issuer_hosts' )->once()->with( [ 'a.com' ], 'wprocket-ai-config' )->andReturn( [ 'wp-rocket.me' ] );

		$this->assertSame( [ 'wp-rocket.me' ], $this->subscriber->filter_allowed_issuer_hosts( [ 'a.com' ], 'wprocket-ai-config' ) );
	}
}
