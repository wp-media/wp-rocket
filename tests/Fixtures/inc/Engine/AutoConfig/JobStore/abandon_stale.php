<?php

$id_1 = 'CONFIG--01HZX0000000000000000000AA';

return [
	'nothing moves one second before the limit' => [
		'config'   => [
			'job' => [ 'started' => 1000 ],
			'now' => 4599,
		],
		'expected' => [
			'moved'  => [],
			'states' => [ 'running' ],
			'writes' => 0,
		],
	],
	'a job stale at the limit is abandoned' => [
		'config'   => [
			'job' => [ 'started' => 1000 ],
			'now' => 4600,
		],
		'expected' => [
			'moved'  => [ $id_1 ],
			'states' => [ 'abandoned' ],
		],
	],
	'a second call changes nothing' => [
		'config'   => [
			'job'       => [ 'started' => 1000 ],
			'prime_now' => 4600,
			'now'       => 99999,
		],
		'expected' => [
			'moved'  => [],
			'states' => [ 'abandoned' ],
			'writes' => 0,
		],
	],
	'testAbandonStaleShouldAbandonAStaleStartingJobAndLeaveFinalOnesAlone' => [
		'config'   => [
			'job'      => [
				'started'  => 1000,
				'finished' => true,
			],
			'starting' => [ 'started' => 1000 ],
			'now'      => 4600,
		],
		'expected' => [
			'moved'  => [ '' ],
			'states' => [ 'final', 'abandoned' ],
		],
	],
];
