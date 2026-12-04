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
	'testCancelShouldPassTheJobId' => [
		'config'   => [ 'post' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'action' => [
				'method' => 'cancel',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'success' => true ],
			],
		],
	],
];
