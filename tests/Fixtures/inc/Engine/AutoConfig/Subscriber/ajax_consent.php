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
	'testConsentShouldReadTheBox' => [
		'config'   => [ 'post' => [ 'consent' => '1' ] ],
		'expected' => [
			'action' => [
				'method' => 'consent',
				'args'   => [ 7, true ],
				'return' => [ 'success' => true ],
			],
		],
	],
	'testConsentShouldBeWithdrawnWhenTheBoxIsNotTicked' => [
		'config'   => [ 'post' => [ 'consent' => '0' ] ],
		'expected' => [
			'action' => [
				'method' => 'consent',
				'args'   => [ 7, false ],
				'return' => [ 'success' => true ],
			],
		],
	],
];
