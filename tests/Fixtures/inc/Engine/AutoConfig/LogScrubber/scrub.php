<?php

$key = 'ab/c"d12';

return [
	'testShouldReplaceTheKeyInValuesIncludingASlashAndAQuote' => [
		'config'   => [
			'key'   => $key,
			'input' => [
				'a' => 'before ' . $key . ' after',
				'b' => $key . $key,
			],
		],
		'expected' => [
			'a' => 'before [redacted] after',
			'b' => '[redacted][redacted]',
		],
	],
	'testShouldReplaceTheKeyInStringKeys' => [
		'config'   => [
			'key'   => $key,
			'input' => [ 'x ' . $key . ' y' => 1 ],
		],
		'expected' => [ 'x [redacted] y' => 1 ],
	],
	'testShouldSuffixKeysThatCollapseAndDropNoValue' => [
		'config'   => [
			'key'   => $key,
			'input' => [
				'[redacted]'    => 'first',
				$key            => 'second',
				'a' . $key      => 'third',
				'[redacted]#2'  => 'fourth',
				'a[redacted]'   => 'fifth',
			],
		],
		'expected' => [
			'[redacted]'     => 'first',
			'[redacted]#2'   => 'second',
			'a[redacted]'    => 'third',
			'[redacted]#2#2' => 'fourth',
			'a[redacted]#2'  => 'fifth',
		],
	],
	'testShouldKeepTheFirstKeyNameAndSuffixTheLaterOnes' => [
		'config'   => [
			'key'   => $key,
			'input' => [
				'k' . $key      => 1,
				'k[redacted]'   => 2,
				'k[redacted]#2' => 3,
			],
		],
		'expected' => [
			'k[redacted]'     => 1,
			'k[redacted]#2'   => 2,
			'k[redacted]#2#2' => 3,
		],
	],
	'testShouldScrubAKeyOfExactlyTheMinimumLength' => [
		'config'   => [
			'key'   => 'abcdef',
			'input' => [ 'a' => 'x abcdef y' ],
		],
		'expected' => [ 'a' => 'x [redacted] y' ],
	],
	'testShouldLeaveAKeyBelowTheMinimumLengthAlone' => [
		'config'   => [
			'key'   => 'abcde',
			'input' => [ 'abcde' => 'x abcde y' ],
		],
		'expected' => [ 'abcde' => 'x abcde y' ],
	],
	'testShouldLeaveAnEmptyKeyAlone' => [
		'config'   => [
			'key'   => '',
			'input' => [ 'abcde' => 'x abcde y' ],
		],
		'expected' => [ 'abcde' => 'x abcde y' ],
	],
	'testShouldLeaveIntegerKeysAndOtherScalarsAlone' => [
		'config'   => [
			'key'   => $key,
			'input' => [ 5 => $key, 6 => 12, 7 => true, 8 => null, 9 => 1.5 ],
		],
		'expected' => [ 5 => '[redacted]', 6 => 12, 7 => true, 8 => null, 9 => 1.5 ],
	],
	'testShouldScrubNestedArrays' => [
		'config'   => [
			'key'   => $key,
			'input' => [
				'steps' => [
					[
						'log' => 'used ' . $key,
						$key  => [ 'deep' => [ 'v' => $key ] ],
					],
				],
			],
		],
		'expected' => [
			'steps' => [
				[
					'log'        => 'used [redacted]',
					'[redacted]' => [ 'deep' => [ 'v' => '[redacted]' ] ],
				],
			],
		],
	],
	'testShouldScrubAPlainString' => [
		'config'   => [
			'key'   => $key,
			'input' => 'a ' . $key,
		],
		'expected' => 'a [redacted]',
	],
];
