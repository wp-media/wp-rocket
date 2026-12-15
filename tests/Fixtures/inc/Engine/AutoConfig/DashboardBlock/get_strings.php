<?php

return [
	'testShouldGiveEveryTextOfTheScript' => [
		'config'   => [],
		'expected' => [
			'working',
			'open_log',
			'service_not_accepted',
			'retry_after',
			'unexpected_answer',
			'request_failed',
			'step_pending',
			'step_running',
			'step_done',
			'step_skipped',
			'setting_enabled',
			'setting_enabled_unverified',
			'setting_disabled',
			'setting_could_not_verify',
			'reload_notice',
		],
	],
];
