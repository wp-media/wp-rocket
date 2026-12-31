<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\LogAction;

use WP_Rocket\Engine\AutoConfig\ClientResult;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\LogAction::build
 *
 * A scenario 'config' can hold:
 * - 'id': the job id asked for.
 * - 'token_error': message of the WP_Error the token source returns instead of a token.
 * - 'kept': the job the store keeps for the id, when it keeps one.
 * - 'result': ['kind', 'data'] of the answer of the service, when it is asked.
 *
 * Its 'expected' holds the 'status' and the 'body' of the answer, and 'asks_store' when the store is asked.
 *
 * @covers \WP_Rocket\Engine\AutoConfig\LogAction::build
 * @uses   \WP_Rocket\Engine\AutoConfig\LogScrubber
 * @uses   \WP_Rocket\Engine\AutoConfig\ClientResult
 * @uses   \WP_Rocket\Engine\AutoConfig\JobStore::is_valid_id
 * @uses   \WP_Rocket\Engine\AutoConfig\JobPresenter::state_label
 *
 * @group AutoConfig
 */
class Build extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		if ( isset( $config['token_error'] ) ) {
			$this->token->shouldReceive( 'for_read' )->with( 7 )->andReturn( new \WP_Error( 'auto_config_consent_required', $config['token_error'] ) );
		}

		if ( ! empty( $expected['asks_store'] ) ) {
			$this->store->shouldReceive( 'get' )->once()->with( $config['id'] )->andReturn( $config['kept'] ?? null );
		} else {
			$this->store->shouldReceive( 'get' )->never();
		}

		if ( isset( $config['result'] ) ) {
			$this->client->shouldReceive( 'job' )->once()->with( self::SERVICE, self::JOB_ID, 'read-token' )->andReturn(
				new ClientResult( $config['result']['kind'], $config['result']['data'] )
			);
		} else {
			$this->client->shouldReceive( 'job' )->never();
		}

		$answer = $this->action->build( $config['id'] );

		$this->assertSame( $expected['status'], $answer['status'] );
		$this->assertSame( $expected['body'], $answer['body'] );
		$this->assertStringNotContainsString( self::KEY, $answer['body'] );
	}
}
