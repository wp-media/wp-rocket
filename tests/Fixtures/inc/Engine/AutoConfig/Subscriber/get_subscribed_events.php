<?php

return [
	'testShouldSubscribeToTheExpectedEvents' => [
		'config'   => [],
		'expected' => [
			'load-settings_page_wprocket' => 'maybe_abandon_stale',
		],
	],
];
