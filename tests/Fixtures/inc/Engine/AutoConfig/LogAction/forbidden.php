<?php

return [
	'testShouldGiveAReadableTextForAForbiddenUser' => [
		'config'   => [],
		'expected' => [
			'status' => 403,
			'body'   => 'You are not allowed to do this.',
		],
	],
];
