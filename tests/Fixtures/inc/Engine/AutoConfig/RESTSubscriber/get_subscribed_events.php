<?php

return [
	'testShouldSubscribeToTheExpectedEvents' => [
		'config'   => [],
		'expected' => [
			'rest_api_init' => 'register_routes',
		],
	],
];
