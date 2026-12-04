<?php

return [
	'testShouldAskForTheActiveJobWithoutAnId' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 200,
			'action' => [
				'method' => 'status',
				'args'   => [ '' ],
				'return' => [ 'success' => true, 'code' => 'running' ],
			],
		],
	],
	'testShouldPassTheJobId' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 200,
			'action' => [
				'method' => 'status',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'success' => true, 'code' => 'final' ],
			],
		],
	],
	'testAnUnknownJobShouldAnswer404' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 404,
			'action' => [
				'method' => 'status',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'success' => false, 'code' => 'no_job' ],
			],
		],
	],
	'testAJobIdThatIsNotATextShouldBeIgnored' => [
		'config'   => [ 'params' => [ 'job_id' => [ 'a' ] ] ],
		'expected' => [
			'status' => 404,
			'action' => [
				'method' => 'status',
				'args'   => [ '' ],
				'return' => [ 'success' => false, 'code' => 'no_job' ],
			],
		],
	],
	'testABusyAnswerShouldBeAConflict' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 409,
			'action' => [
				'method' => 'status',
				'args'   => [ '' ],
				'return' => [ 'success' => false, 'code' => 'busy' ],
			],
		],
	],
	'testAServiceErrorShouldBeABadGateway' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 502,
			'action' => [
				'method' => 'status',
				'args'   => [ '' ],
				'return' => [ 'success' => false, 'code' => 'error' ],
			],
		],
	],
];
