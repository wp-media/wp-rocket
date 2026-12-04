<?php

return [
	'testAnInvalidNonceShouldStopBeforeAnythingElse' => [
		'config'   => [ 'nonce' => false ],
		'expected' => [ 'exception' => 'bad nonce' ],
	],
	'testAUserWithoutTheCapabilityShouldBeRefusedWith403' => [
		'config'   => [ 'capable' => false ],
		'expected' => [
			'exception' => 'request ended',
			'forbidden' => 403,
		],
	],
	'testStartShouldPassTheFieldsWithoutChangingThem' => [
		'config'   => [
			'post' => [
				'options' => "Minify_CSS,\ndelay_js",
				// Only the end is trimmed, so a blank first line keeps the line numbers of the messages right.
				'pages'   => "\n/caf%C3%A9/\n/a/\n\n",
			],
		],
		'expected' => [
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', "Minify_CSS,\ndelay_js", "\n/caf%C3%A9/\n/a/" ],
				'return' => [
					'success' => false,
					'code'    => 'busy',
				],
			],
		],
	],
	'testStartShouldPassEmptyFieldsWhenNothingIsPosted' => [
		'config'   => [ 'post' => [] ],
		'expected' => [
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '', '' ],
				'return' => [ 'success' => true ],
			],
		],
	],
	'testAFieldThatIsNotATextShouldBeIgnored' => [
		'config'   => [ 'post' => [ 'options' => [ 'a' ] ] ],
		'expected' => [
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '', '' ],
				'return' => [ 'success' => true ],
			],
		],
	],
];
