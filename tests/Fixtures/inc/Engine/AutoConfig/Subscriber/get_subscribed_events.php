<?php

return [
	'testShouldSubscribeToTheExpectedEvents' => [
		'config'   => [],
		'expected' => [
			'wp_ajax_rocket_auto_config_consent' => 'ajax_consent',
			'wp_ajax_rocket_auto_config_start'   => 'ajax_start',
			'wp_ajax_rocket_auto_config_status'  => 'ajax_status',
			'wp_ajax_rocket_auto_config_cancel'  => 'ajax_cancel',
			'load-settings_page_wprocket'        => 'maybe_abandon_stale',
		],
	],
];
