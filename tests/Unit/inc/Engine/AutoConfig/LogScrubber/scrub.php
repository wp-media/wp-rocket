<?php
declare(strict_types=1);

namespace WP_Rocket\Tests\Unit\inc\Engine\AutoConfig\LogScrubber;

use WP_Rocket\Engine\AutoConfig\LogScrubber;
use WP_Rocket\Tests\Unit\TestCase;

/**
 * Test class covering \WP_Rocket\Engine\AutoConfig\LogScrubber::scrub
 *
 * @covers \WP_Rocket\Engine\AutoConfig\LogScrubber::scrub
 * @covers \WP_Rocket\Engine\AutoConfig\LogScrubber::unique_name
 *
 * @group AutoConfig
 */
class TestScrub extends TestCase {
	const KEY = 'ab/c"d12';

	public function testShouldReplaceTheKeyInValuesIncludingASlashAndAQuote() {
		$this->assertSame(
			[ 'a' => 'before [redacted] after', 'b' => '[redacted][redacted]' ],
			LogScrubber::scrub( [ 'a' => 'before ' . self::KEY . ' after', 'b' => self::KEY . self::KEY ], self::KEY )
		);
	}

	public function testShouldReplaceTheKeyInStringKeys() {
		$this->assertSame(
			[ 'x [redacted] y' => 1 ],
			LogScrubber::scrub( [ 'x ' . self::KEY . ' y' => 1 ], self::KEY )
		);
	}

	public function testShouldSuffixKeysThatCollapseAndDropNoValue() {
		$input = [
			'[redacted]'                => 'first',
			self::KEY                   => 'second',
			'a' . self::KEY             => 'third',
			'[redacted]#2'              => 'fourth',
			'a[redacted]'               => 'fifth',
		];

		$this->assertSame(
			[
				'[redacted]'     => 'first',
				'[redacted]#2'   => 'second',
				'a[redacted]'    => 'third',
				'[redacted]#2#2' => 'fourth',
				'a[redacted]#2'  => 'fifth',
			],
			LogScrubber::scrub( $input, self::KEY )
		);
	}

	public function testShouldKeepTheFirstKeyNameAndSuffixTheLaterOnes() {
		$input = [
			'k' . self::KEY => 1,
			'k[redacted]'   => 2,
			'k[redacted]#2' => 3,
		];

		$this->assertSame(
			[
				'k[redacted]'    => 1,
				'k[redacted]#2'  => 2,
				'k[redacted]#2#2' => 3,
			],
			LogScrubber::scrub( $input, self::KEY )
		);
	}

	public function testShouldScrubAKeyOfExactlyTheMinimumLength() {
		$this->assertSame( [ 'a' => 'x [redacted] y' ], LogScrubber::scrub( [ 'a' => 'x abcdef y' ], 'abcdef' ) );
	}

	public function testShouldLeaveAKeyBelowTheMinimumLengthAlone() {
		$input = [ 'abcde' => 'x abcde y' ];

		$this->assertSame( $input, LogScrubber::scrub( $input, 'abcde' ) );
		$this->assertSame( $input, LogScrubber::scrub( $input, '' ) );
	}

	public function testShouldLeaveIntegerKeysAndOtherScalarsAlone() {
		$input = [ 5 => self::KEY, 6 => 12, 7 => true, 8 => null, 9 => 1.5 ];

		$this->assertSame( [ 5 => '[redacted]', 6 => 12, 7 => true, 8 => null, 9 => 1.5 ], LogScrubber::scrub( $input, self::KEY ) );
	}

	public function testShouldScrubNestedArrays() {
		$input = [
			'steps' => [
				[ 'log' => 'used ' . self::KEY, self::KEY => [ 'deep' => [ 'v' => self::KEY ] ] ],
			],
		];

		$this->assertSame(
			[
				'steps' => [
					[ 'log' => 'used [redacted]', '[redacted]' => [ 'deep' => [ 'v' => '[redacted]' ] ] ],
				],
			],
			LogScrubber::scrub( $input, self::KEY )
		);
	}

	public function testShouldScrubAPlainString() {
		$this->assertSame( 'a [redacted]', LogScrubber::scrub( 'a ' . self::KEY, self::KEY ) );
	}

	public function testTheKeyShouldNotSurviveInTheEncodedAnswer() {
		$scrubbed = LogScrubber::scrub( [ self::KEY => self::KEY, 'n' => [ 'v' => self::KEY ] ], self::KEY );
		$encoded  = json_encode( $scrubbed, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );

		$this->assertStringNotContainsString( self::KEY, $encoded );
		$this->assertStringNotContainsString( 'ab/c', $encoded );
	}
}
