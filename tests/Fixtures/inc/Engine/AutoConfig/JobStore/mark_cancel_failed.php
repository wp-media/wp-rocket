<?php

return [
	'refused from final' => [
		'config'   => [ 'job' => [ 'state' => 'final' ] ],
		'expected' => [
			'result' => false,
			'state'  => 'final',
		],
	],
	'refused from abandoned' => [
		'config'   => [ 'job' => [ 'state' => 'abandoned' ] ],
		'expected' => [
			'result' => false,
			'state'  => 'abandoned',
		],
	],
	'refused from starting' => [
		'config'   => [ 'job' => [ 'state' => 'starting' ] ],
		'expected' => [
			'result' => false,
			'state'  => 'starting',
		],
	],
	'refused from cancel_requested' => [
		'config'   => [ 'job' => [ 'state' => 'cancel_requested' ] ],
		'expected' => [
			'result' => false,
			'state'  => 'cancel_requested',
		],
	],
	'works from running' => [
		'config'   => [ 'job' => [] ],
		'expected' => [
			'result' => true,
			'state'  => 'cancel_failed',
		],
	],
];
