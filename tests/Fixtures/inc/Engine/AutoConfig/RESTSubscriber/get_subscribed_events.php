<?php

return [
	'testShouldSubscribeToTheExpectedEvents' => [
		'config'   => [],
		'expected' => [
			'rest_api_init'          => 'register_routes',
			'rest_pre_serve_request' => [ 'serve_text', 10, 3 ],
		],
	],
];
