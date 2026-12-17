<?php

$id_1 = 'CONFIG--01HZX0000000000000000000AA';

return [
	'not stale one second before the limit' => [
		'config'   => [
			'job' => [ 'started' => 1000 ],
			'now' => 4599,
		],
		'expected' => [
			'ids'    => [],
			'writes' => 0,
		],
	],
	'stale at the limit' => [
		'config'   => [
			'job' => [ 'started' => 1000 ],
			'now' => 4600,
		],
		'expected' => [
			'ids'    => [ $id_1 ],
			'writes' => 0,
		],
	],
	'not stale once abandoned' => [
		'config'   => [
			'job' => [
				'started' => 1000,
				'state'   => 'abandoned',
			],
			'now' => 99999,
		],
		'expected' => [
			'ids'    => [],
			'writes' => 0,
		],
	],
];
