<?php

return [
	'testLogShouldBeRefusedWithoutTheCapabilityAndAskNothing' => [
		'config'   => [ 'capable' => false ],
		'expected' => [
			'log'      => [
				'method' => 'forbidden',
				'args'   => [],
				'return' => [ 'status' => 403, 'body' => 'no' ],
			],
			'wp_die'   => 'no',
			'response' => 403,
		],
	],
	'testLogShouldCheckItsOwnNonceWithoutDyingAndSayTheLinkExpired' => [
		'config'   => [ 'nonce' => false ],
		'expected' => [
			'log'      => [
				'method' => 'expired',
				'args'   => [],
				'return' => [ 'status' => 403, 'body' => 'expired' ],
			],
			'wp_die'   => 'expired',
			'response' => 403,
		],
	],
	'testLogShouldPassTheJobIdAndEndWithWpDie' => [
		'config'   => [ 'job' => 'CONFIG--01HZX0000000000000000000AA' ],
		'expected' => [
			'log'      => [
				'method' => 'build',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'status' => 200, 'body' => 'text' ],
			],
			'wp_die'   => 'text',
			'response' => 200,
		],
	],
	'testLogShouldPassAnEmptyIdWhenTheJobIsNotAText' => [
		'config'   => [ 'job' => [ 'a' ] ],
		'expected' => [
			'log'      => [
				'method' => 'build',
				'args'   => [ '' ],
				'return' => [ 'status' => 400, 'body' => 'bad' ],
			],
			'wp_die'   => 'bad',
			'response' => 400,
		],
	],
	'testLogShouldPassAnEmptyIdWhenTheJobIsMissing' => [
		'config'   => [],
		'expected' => [
			'log'      => [
				'method' => 'build',
				'args'   => [ '' ],
				'return' => [ 'status' => 400, 'body' => 'bad' ],
			],
			'wp_die'   => 'bad',
			'response' => 400,
		],
	],
	'testTheBodyShouldBeSentAsIsWhenThePlainTextHeadersWereSent' => [
		'config'   => [ 'job' => 'CONFIG--01HZX0000000000000000000AA' ],
		'expected' => [
			'log'      => [
				'method' => 'build',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'status' => 200, 'body' => '<script>alert(1)</script>' ],
			],
			'wp_die'   => '<script>alert(1)</script>',
			'response' => 200,
		],
	],
	'testTheBodyShouldBeEscapedWhenTheHeadersWereAlreadySent' => [
		'config'   => [ 'job' => 'CONFIG--01HZX0000000000000000000AA', 'headers' => false ],
		'expected' => [
			'log'      => [
				'method' => 'build',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'status' => 200, 'body' => '<script>alert(1)</script>' ],
			],
			'wp_die'   => '&lt;script&gt;alert(1)&lt;/script&gt;',
			'response' => 200,
		],
	],
];
