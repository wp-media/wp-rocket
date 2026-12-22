<?php

return [
	'testShouldGiveEveryTextOfTheScript' => [
		'config'   => [],
		'expected' => [
			'keys'  => [
				'service_not_accepted',
				'retry_after',
				'unexpected_answer',
				'request_failed',
				'start_waiting',
				'start_nothing',
				'title_running',
				'title_finished',
				'step_in_progress',
				'step_in_progress_short',
				'step_skipped',
				'setting_enabled',
				'setting_enabled_unverified',
				'setting_disabled',
				'setting_could_not_verify',
				'setting_not_applied',
				'save_settings',
				'save_failed',
				'reload_page',
			],
			// Translated with the rocket text domain.
			'texts' => [
				'setting_not_applied' => 'rocket:Safe to use, not applied. Turn it on in its settings tab.',
				'reload_page'         => 'rocket:Reload this page before you change other settings.',
			],
		],
	],
];
