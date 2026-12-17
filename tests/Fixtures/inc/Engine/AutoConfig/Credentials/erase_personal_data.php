<?php

return [
	'testEraserShouldDeleteTheConsent' => [
		'config'   => [
			'email'       => 'a@example.com',
			'user'        => [ 'ID' => 7 ],
			'has_consent' => true,
		],
		'expected' => [
			'items_removed'  => true,
			'items_retained' => false,
			'messages'       => [],
			'done'           => true,
		],
	],
	'testEraserShouldDoNothingForAnUnknownEmail' => [
		'config'   => [
			'email' => 'nobody@example.com',
			'user'  => false,
		],
		'expected' => [
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => [],
			'done'           => true,
		],
	],
	'testEraserShouldReportNothingRemovedWithoutConsent' => [
		'config'   => [
			'email'       => 'a@example.com',
			'user'        => [ 'ID' => 7 ],
			'has_consent' => false,
		],
		'expected' => [
			'items_removed'  => false,
			'items_retained' => false,
			'messages'       => [],
			'done'           => true,
		],
	],
];
