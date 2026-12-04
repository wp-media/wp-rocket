<?php

return [
	'schedule_when_not_scheduled'      => [
		'config'   => [
			'next_scheduled' => false,
		],
		'expected' => [
			'scheduled' => true,
		],
	],
	'do_nothing_when_already_scheduled' => [
		'config'   => [
			'next_scheduled' => 1700000000,
		],
		'expected' => [
			'scheduled' => false,
		],
	],
];
