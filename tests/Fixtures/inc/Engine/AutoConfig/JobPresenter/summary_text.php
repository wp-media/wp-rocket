<?php

return [
	'testShouldShowTheFailureReasonAndThatTheSiteWasNotRestored' => [
		'config'   => [
			'summary' => [
				'outcome'          => 'failed',
				'restore_verified' => false,
				'enabled'          => 0,
				'disabled'         => 0,
				'failure_reason'   => 'timeout',
			],
		],
		'expected' => [ 'contains' => [ 'Site restored: No', 'Reason: timeout' ] ],
	],
];
