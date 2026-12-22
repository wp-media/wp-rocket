<?php

$id_1 = 'CONFIG--01HZX0000000000000000000AA';

return [
	'testAJobThatJustStartedShouldBeAbandoned' => [
		'config'   => [
			'job' => [ 'started' => time() ],
		],
		'expected' => [
			'moved'  => [ $id_1 ],
			'states' => [ 'abandoned' ],
			'writes' => 1,
		],
	],
	'testEveryActiveStateShouldBeAbandoned' => [
		'config'   => [
			'job' => [
				'started' => time(),
				'state'   => 'cancel_failed',
			],
			'starting' => [ 'started' => time() ],
		],
		'expected' => [
			'moved'  => [ $id_1, '' ],
			'states' => [ 'abandoned', 'abandoned' ],
			'writes' => 1,
		],
	],
	'testAFinalJobShouldBeLeftAlone' => [
		'config'   => [
			'job' => [
				'started'  => 1000,
				'finished' => true,
			],
		],
		'expected' => [
			'moved'  => [],
			'states' => [ 'final' ],
			'writes' => 0,
		],
	],
	'testNoJobShouldWriteNothing' => [
		'config'   => [],
		'expected' => [
			'moved'  => [],
			'states' => [],
			'writes' => 0,
		],
	],
];
