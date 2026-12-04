<?php

return [
	'testShouldGiveAReadableTextForAnExpiredLink' => [
		'config'   => [],
		'expected' => [
			'status' => 403,
			'body'   => 'This link has expired. Open the log again from the WP Rocket dashboard.',
		],
	],
];
