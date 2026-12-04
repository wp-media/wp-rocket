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
	'works from running' => [
		'config'   => [ 'job' => [] ],
		'expected' => [
			'result' => true,
			'state'  => 'cancel_requested',
		],
	],
	'testCancelMarksShouldWorkFromCancelFailed: cancel can be retried' => [
		'config'   => [ 'job' => [ 'state' => 'cancel_failed' ] ],
		'expected' => [
			'result' => true,
			'state'  => 'cancel_requested',
		],
	],
	'refused for another job id' => [
		'config'   => [
			'job' => [],
			'id'  => 'CONFIG--01HZX0000000000000000000ZZ',
		],
		'expected' => [ 'result' => false ],
	],
];
