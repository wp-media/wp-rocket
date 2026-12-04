<?php

return [
	'not stale one second before the limit' => [
		'config'   => [
			'job' => [ 'started' => 1000 ],
			'now' => 4599,
		],
		'expected' => [
			'stale'  => false,
			'writes' => 0,
		],
	],
	'stale at the limit' => [
		'config'   => [
			'job' => [ 'started' => 1000 ],
			'now' => 4600,
		],
		'expected' => [
			'stale'  => true,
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
			'stale'  => false,
			'writes' => 0,
		],
	],
];
