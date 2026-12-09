<?php

return [
	'test_data' => [
		'shouldDoNothingWhenNotWPRSettingsPage' => [
			'config' => [
				'current_screen'    => (object) [
					'id' => 'dashboard',
				],
				'capability'        => true,
				'boxes'             => [],
				'manual_preload'    => 1,
				'transient'         => false,
				'saas_transient'         => false,
			],
			'expected' => false,
		],
		'shouldDoNothingWhenNoCapability' => [
			'config' => [
				'current_screen'    => (object) [
					'id' => 'settings_page_wprocket',
				],
				'capability'        => false,
				'boxes'             => [],
				'manual_preload'    => 1,
				'transient'         => false,
				'saas_transient'         => false,
			],
			'expected' => false,
		],
		'shouldDoNothingWhenSaasError' => [
			'config' => [
				'current_screen'    => (object) [
					'id' => 'settings_page_wprocket',
				],
				'capability'        => true,
				'boxes'             => [],
				'manual_preload'    => 0,
				'transient'         => false,
				'saas_transient'         => true,
			],
			'expected' => false,
		],
		'shouldOpenTheAssistantFromTheDocumentationLink' => [
			'config' => [
				'current_screen'    => (object) [
					'id' => 'settings_page_wprocket',
				],
				'capability'        => true,
				'boxes'             => [],
				'manual_preload'    => 1,
				'transient'         => false,
				'saas_transient'    => false,
			],
			'expected' => [
				'message_contains'     => [
					'<a href="http://example.org" data-wap-prompt="I need help with \'WP Rocket\' > \'Remove Unused CSS\'" data-wpr_track_button="Documentation Link" data-wpr_track_context="General" rel="noopener noreferrer" target="_blank">documentation</a>',
				],
				'message_not_contains' => [ 'data-beacon-article' ],
			],
		],
	],
];
