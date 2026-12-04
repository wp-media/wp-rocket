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
	'testStatusAndCancelShouldPassTheJobId' => [
		'config'   => [ 'post' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'action' => [
				'method' => 'status',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'success' => true ],
			],
		],
	],
	'testTheJobRowsOfAnAnswerShouldCarryTheLogAddress' => [
		'config'   => [
			'display' => true,
			'post'    => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ],
		],
		'expected' => [
			'log_address' => 'action=rocket_auto_config_log&job=CONFIG--01HZX0000000000000000000AA',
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
