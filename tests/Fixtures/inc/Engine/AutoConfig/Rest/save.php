<?php

return [
	'forwards the rejected list' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA', 'rejected' => [ 'lazyload', 'minify_js' ] ] ],
		'expected' => [
			'status' => 200,
			'action' => [
				'target' => 'save_action',
				'method' => 'save',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA', [ 'lazyload', 'minify_js' ] ],
				'return' => [ 'success' => true, 'code' => 'saved' ],
			],
		],
	],
	'missing rejected is an empty list' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 200,
			'action' => [
				'target' => 'save_action',
				'method' => 'save',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA', [] ],
				'return' => [ 'success' => true, 'code' => 'saved' ],
			],
		],
	],
	'not_saveable answers 409' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 409,
			'action' => [
				'target' => 'save_action',
				'method' => 'save',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA', [] ],
				'return' => [ 'success' => false, 'code' => 'not_saveable' ],
			],
		],
	],
	'no_job answers 404' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 404,
			'action' => [
				'target' => 'save_action',
				'method' => 'save',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA', [] ],
				'return' => [ 'success' => false, 'code' => 'no_job' ],
			],
		],
	],
	'busy answers 409' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 409,
			'action' => [
				'target' => 'save_action',
				'method' => 'save',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA', [] ],
				'return' => [ 'success' => false, 'code' => 'busy' ],
			],
		],
	],
	'error answers 502' => [
		'config'   => [ 'params' => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ] ],
		'expected' => [
			'status' => 502,
			'action' => [
				'target' => 'save_action',
				'method' => 'save',
				'args'   => [ 'CONFIG--01HZX0000000000000000000AA', [] ],
				'return' => [ 'success' => false, 'code' => 'error' ],
			],
		],
	],
];
