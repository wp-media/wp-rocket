<?php
return [
	'completedJobShouldUnlockBeforeCompleteHook' => [
		'config' => [
			'row'      => [
				'url'        => 'https://example.org/url',
				'job_id'     => 'job',
				'queue_name' => 'queue',
				'is_mobile'  => false,
			],
			'response' => [
				'code' => 200,
			],
		],
		'expected' => [ 'rocket_preload_unlock_url', 'process', 'rocket_saas_complete_job_status' ],
	],
];
