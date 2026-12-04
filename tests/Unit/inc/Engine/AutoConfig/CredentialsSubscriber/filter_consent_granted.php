<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\CredentialsSubscriber;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\CredentialsSubscriber::filter_consent_granted
 *
 * @group AutoConfig
 */
class FilterConsentGranted extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$this->credentials->shouldReceive( 'filter_consent_granted' )->once()->with( $config['granted'], $config['user_id'], $config['product'] )->andReturn( $config['delegate_returns'] );

		$this->assertSame( $expected, $this->subscriber->filter_consent_granted( $config['granted'], $config['user_id'], $config['product'] ) );
	}
}
