<?php

return [
	'testShouldRegisterTheEraser' => [
		'config'   => [
			'erasers' => [ 'other' => [ 'callback' => 'x' ] ],
		],
		'expected' => [
			'keys'     => [ 'other', 'wp-rocket-auto-config' ],
			'eraser'   => 'wp-rocket-auto-config',
			'callback' => 'erase_personal_data',
		],
	],
];
