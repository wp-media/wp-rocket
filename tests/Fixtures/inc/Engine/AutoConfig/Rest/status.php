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
	'testTheJobRowsOfAnAnswerShouldCarryTheLogAddress' => [
		'config'   => [
			'display' => true,
			'params'  => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ],
		],
		'expected' => [
			'status'      => 200,
			'log_address' => 'wp-rocket/v1/auto-config/jobs/CONFIG--01HZX0000000000000000000AA/log?_wpnonce=abc123',
			'action'      => [
				'method' => 'status',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [
					'success' => true,
					'job'     => [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'started' => 10, 'state' => 'running', 'summary' => null ],
					'jobs'    => [
						[ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'started' => 10, 'state' => 'running', 'summary' => null ],
						[ 'id' => '', 'started' => 10, 'state' => 'starting', 'summary' => null ],
					],
				],
			],
		],
	],
];
