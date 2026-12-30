<?php

$scenarios = [
	'testNoStatusYetShouldBeRunning' => [
		'config'   => [
			'service_state' => '',
			'error'         => '',
		],
		'expected' => 'running',
	],
	'testQueuedShouldBeRunning' => [
		'config'   => [
			'service_state' => 'queued',
			'error'         => '',
		],
		'expected' => 'running',
	],
	'testRunningShouldBeRunning' => [
		'config'   => [
			'service_state' => 'running',
			'error'         => '',
		],
		'expected' => 'running',
	],
	'testSucceededShouldBeFinished' => [
		'config'   => [
			'service_state' => 'succeeded',
			'error'         => '',
		],
		'expected' => 'finished',
	],
	'testCancelledShouldBeCancelled' => [
		'config'   => [
			'service_state' => 'cancelled',
			'error'         => '',
		],
		'expected' => 'cancelled',
	],
	'testAFailureOfOursShouldBeFailed' => [
		'config'   => [
			'service_state' => 'failed',
			'error'         => 'check_infrastructure_failed',
		],
		'expected' => 'failed',
	],
	'testASiteNotRestoredShouldBeFailed' => [
		'config'   => [
			'service_state' => 'failed',
			'error'         => 'finalize_failed',
		],
		'expected' => 'failed',
	],
	'testATimeoutShouldBeFailed' => [
		'config'   => [
			'service_state' => 'failed',
			'error'         => 'job_timeout',
		],
		'expected' => 'failed',
	],
	'testAnUnexpectedStepErrorShouldBeFailed' => [
		'config'   => [
			'service_state' => 'failed',
			'error'         => 'step_failed:check',
		],
		'expected' => 'failed',
	],
	'testAFailureWithoutReasonShouldBeFailed' => [
		'config'   => [
			'service_state' => 'failed',
			'error'         => '',
		],
		'expected' => 'failed',
	],
];

foreach ( [ 'credentials_invalid', 'wp_rocket_unavailable', 'wp_route_refused', 'wp_permission_refused', 'site_unreachable', 'site_error', 'site_url_not_allowed', 'site_redirected', 'site_throttling', 'no_targets', 'baseline_failed', 'target_unstable', 'target_failed' ] as $reason ) {
	$scenarios[ 'testASiteThatCannotBeTestedShouldBeCouldNotTest: ' . $reason ] = [
		'config'   => [
			'service_state' => 'failed',
			'error'         => $reason,
		],
		'expected' => 'could_not_test',
	];
}

return $scenarios;
