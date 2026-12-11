<?php
return [
	'manualPreloadOffShouldOnlyRequeueExistingRow' => [
		'config' => [
			'manual_preload' => false,
			'url' => 'https://example.org/url',
		],
		'expected' => [
			'cleaned' => false,
			'requeued' => true,
		],
	],
	'manualPreloadOnShouldCleanAndReleaseLock' => [
		'config' => [
			'manual_preload' => true,
			'url' => 'https://example.org/url',
		],
		'expected' => [
			'cleaned' => true,
			'requeued' => false,
		],
	],
];
