<?php

return [
	'testShouldCancelTheActiveJobWithoutAnId' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 200,
			'action' => [
				'method' => 'cancel',
				'args'   => [ '' ],
				'return' => [ 'success' => true, 'code' => 'cancel_requested' ],
			],
		],
	],
	'testShouldPassTheJobId' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 200,
			'action' => [
				'method' => 'cancel',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'success' => true, 'code' => 'cancel_requested' ],
			],
		],
	],
	'testCancelFailing_no_job_ShouldAnswer404' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 404,
			'action' => [
				'method' => 'cancel',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'success' => false, 'code' => 'no_job' ],
			],
		],
	],
	'testCancelFailing_not_found_ShouldAnswer404' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 404,
			'action' => [
				'method' => 'cancel',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'success' => false, 'code' => 'not_found' ],
			],
		],
	],
	'testCancelFailing_not_started_ShouldAnswer409' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 409,
			'action' => [
				'method' => 'cancel',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'success' => false, 'code' => 'not_started' ],
			],
		],
	],
	'testCancelFailing_not_running_ShouldAnswer409' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 409,
			'action' => [
				'method' => 'cancel',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'success' => false, 'code' => 'not_running' ],
			],
		],
	],
	'testCancelFailing_cancel_late_ShouldAnswer409' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 409,
			'action' => [
				'method' => 'cancel',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'success' => false, 'code' => 'cancel_late' ],
			],
		],
	],
	'testCancelFailing_busy_ShouldAnswer409' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 409,
			'action' => [
				'method' => 'cancel',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'success' => false, 'code' => 'busy' ],
			],
		],
	],
	'testCancelFailing_error_ShouldAnswer502' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 502,
			'action' => [
				'method' => 'cancel',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'success' => false, 'code' => 'error' ],
			],
		],
	],
	'testCancelFailing_timeout_ShouldAnswer504' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 504,
			'action' => [
				'method' => 'cancel',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA' ],
				'return' => [ 'success' => false, 'code' => 'timeout' ],
			],
		],
	],
];
