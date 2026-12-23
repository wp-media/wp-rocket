<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\LogAction;

use WP_Rocket\Engine\AutoConfig\ClientResult;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\LogAction::build with the readable text format, and the default
 * format that must stay the pretty JSON of the job.
 *
 * A scenario 'config' can hold 'format' (the format asked, none by default) and 'result' (['kind', 'data'] of the
 * answer of the service). Its 'expected' holds the 'status' and the 'body' of the answer.
 *
 * @covers \WP_Rocket\Engine\AutoConfig\LogAction::build
 * @uses   \WP_Rocket\Engine\AutoConfig\LogScrubber
 * @uses   \WP_Rocket\Engine\AutoConfig\ClientResult
 * @uses   \WP_Rocket\Engine\AutoConfig\OptionLabels
 * @uses   \WP_Rocket\Engine\AutoConfig\JobStore::is_valid_id
 * @uses   \WP_Rocket\Engine\AutoConfig\JobPresenter::state_label
 *
 * @group AutoConfig
 */
class BuildText extends TestCase {
	/**
	 * @dataProvider configTestData
	 */
	public function testShouldReturnExpected( $config, $expected ) {
		$kept = [
			'id'          => self::JOB_ID,
			'service_url' => self::SERVICE,
			'started'     => 1000,
			'state'       => 'final',
		];

		$this->store->shouldReceive( 'get' )->once()->with( self::JOB_ID )->andReturn( $kept );

		$text_mode = 'text' === ( $config['format'] ?? '' );
		$result    = new ClientResult( $config['result']['kind'], $config['result']['data'] );

		$this->client->shouldReceive( 'log' )->times( $text_mode ? 1 : 0 )->with( self::SERVICE, self::JOB_ID, 'read-token' )->andReturn( $result );
		$this->client->shouldReceive( 'job' )->times( $text_mode ? 0 : 1 )->with( self::SERVICE, self::JOB_ID, 'read-token' )->andReturn( $result );

		$answer = isset( $config['format'] )
			? $this->action->build( self::JOB_ID, $config['format'] )
			: $this->action->build( self::JOB_ID );

		$this->assertSame( $expected['status'], $answer['status'] );
		$this->assertSame( $expected['body'], $answer['body'] );
		$this->assertStringNotContainsString( self::KEY, $answer['body'] );
	}
}
