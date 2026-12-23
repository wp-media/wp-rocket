<?php

$targets = [
	[
		'id'  => 'home',
		'url' => 'https://site.example.com/',
	],
	[
		'id'  => 'post',
		'url' => 'https://site.example.com/hello/',
	],
];

// A kept job with the given fields.
$job = function ( array $fields ): array {
	return array_merge(
		[
			'id'            => 'CONFIG--01HZX0000000000000000000AA',
			'started'       => 86400,
			'state'         => 'running',
			'service_state' => 'running',
			'error'         => '',
			'summary'       => null,
			'settings'      => [],
		],
		$fields
	);
};

$settings = [
	[
		'option' => 'minify_css',
		'status' => 'enabled',
	],
];

return [
	'testShouldPassTheTargetsThrough' => [
		'config'   => [
			'job' => [
				'id'      => 'CONFIG--01HZX0000000000000000000AA',
				'started' => 86400,
				'state'   => 'running',
				'targets' => $targets,
			],
		],
		'expected' => [ 'targets' => $targets ],
	],
	'testAJobWithoutTargetsShouldHaveAnEmptyList' => [
		'config'   => [ 'job' => [ 'id' => '', 'started' => 0, 'state' => 'starting' ] ],
		'expected' => [ 'targets' => [] ],
	],
	'testARunningJobShouldBeRunning' => [
		'config'   => [ 'job' => $job( [] ) ],
		'expected' => [
			'screen_state'    => 'running',
			'screen_message'  => 'The test is running.',
			'restore_message' => '',
		],
	],
	'testAStartingJobWithoutStatusShouldBeRunning' => [
		'config'   => [ 'job' => $job( [ 'state' => 'starting', 'service_state' => '' ] ) ],
		'expected' => [ 'screen_state' => 'running' ],
	],
	'testAJobBeingCancelledShouldBeRunningWithTheCancelMessage' => [
		'config'   => [ 'job' => $job( [ 'state' => 'cancel_requested' ] ) ],
		'expected' => [
			'screen_state'    => 'running',
			'screen_message'  => 'The test is being cancelled.',
			'restore_message' => '',
		],
	],
	'testAFinishedJobShouldBeFinished' => [
		'config'   => [
			'job' => $job(
				[
					'state'         => 'final',
					'service_state' => 'succeeded',
					'settings'      => $settings,
				]
			),
		],
		'expected' => [
			'screen_state'    => 'finished',
			'screen_message'  => 'The test is finished.',
			'restore_message' => 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.',
		],
	],
	'testAFinishedJobWithAVerifiedFullRestoreShouldSayTheSettingsAreBack' => [
		'config'   => [
			'job' => $job(
				[
					'state'         => 'final',
					'service_state' => 'succeeded',
					'settings'      => $settings,
					'summary'       => [
						'outcome'          => 'succeeded',
						'restore_verified' => true,
						'restore_full'     => true,
						'enabled'          => 1,
						'disabled'         => 0,
					],
				]
			),
		],
		'expected' => [
			'screen_state'    => 'finished',
			'restore_message' => 'Your settings are as they were before the test.',
		],
	],
	'testAFinishedJobVerifiedWithoutTheFullModeShouldAskToCheckTheSettings' => [
		'config'   => [
			'job' => $job(
				[
					'state'         => 'final',
					'service_state' => 'succeeded',
					'settings'      => $settings,
					'summary'       => [
						'outcome'          => 'succeeded',
						'restore_verified' => true,
						'restore_full'     => false,
						'enabled'          => 1,
						'disabled'         => 0,
					],
				]
			),
		],
		'expected' => [
			'screen_state'    => 'finished',
			'restore_message' => 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.',
		],
	],
	'testEachSettingShouldSayWhetherSaveCanSwitchItOff' => [
		'config'   => [
			'job' => $job(
				[
					'state'         => 'final',
					'service_state' => 'succeeded',
					'settings'      => [
						[ 'option' => 'minify_css', 'status' => 'enabled' ],
						[ 'option' => 'lazyload', 'status' => 'enabled_unverified' ],
						[ 'option' => 'lazyload_iframes', 'status' => 'disabled' ],
						[ 'option' => 'delay_js', 'status' => 'enabled' ],
						[ 'option' => 'consumer_key', 'status' => 'enabled' ],
					],
				]
			),
		],
		'expected' => [
			'settings' => [
				[ 'option' => 'minify_css', 'status' => 'enabled', 'toggleable' => true ],
				[ 'option' => 'lazyload', 'status' => 'enabled_unverified', 'toggleable' => true ],
				[ 'option' => 'lazyload_iframes', 'status' => 'disabled', 'toggleable' => false ],
				[ 'option' => 'delay_js', 'status' => 'enabled', 'toggleable' => false ],
				[ 'option' => 'consumer_key', 'status' => 'enabled', 'toggleable' => false ],
			],
		],
	],
	'testAFinishedJobThatTestedNothingShouldSayThereWasNothingToTest' => [
		'config'   => [
			'job' => $job(
				[
					'state'         => 'final',
					'service_state' => 'succeeded',
					'summary'       => [
						'outcome'  => 'succeeded',
						'enabled'  => 0,
						'disabled' => 0,
					],
				]
			),
		],
		'expected' => [
			'screen_state'   => 'finished',
			'screen_message' => 'There was nothing to test: no setting needed to be tried on your website.',
		],
	],
	'testAFinishedJobKeptBeforeTheSettingsListShouldNotSayThereWasNothingToTest' => [
		'config'   => [
			'job' => $job(
				[
					'state'         => 'final',
					'service_state' => '',
					'settings'      => [],
					'summary'       => [
						'outcome'  => 'succeeded',
						'enabled'  => 3,
						'disabled' => 0,
					],
				]
			),
		],
		'expected' => [
			'screen_state'   => 'finished',
			'screen_message' => 'The test is finished.',
		],
	],
	'testACancelledJobShouldBeCancelled' => [
		'config'   => [
			'job' => $job(
				[
					'state'         => 'final',
					'service_state' => 'cancelled',
				]
			),
		],
		'expected' => [
			'screen_state'    => 'cancelled',
			'screen_message'  => 'The test was cancelled.',
			'restore_message' => 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.',
		],
	],
	'testASiteThatCannotBeTestedShouldBeCouldNotTest' => [
		'config'   => [
			'job' => $job(
				[
					'state'         => 'final',
					'service_state' => 'failed',
					'error'         => 'site_unreachable',
				]
			),
		],
		'expected' => [
			'screen_state'   => 'could_not_test',
			'screen_message' => 'Your website could not be tested.',
		],
	],
	'testATimedOutJobWhoseRestoreWasNotVerifiedShouldAskToCheckTheSettings' => [
		'config'   => [
			'job' => $job(
				[
					'state'         => 'final',
					'service_state' => 'failed',
					'error'         => 'job_timeout',
					'summary'       => [
						'outcome'          => 'failed',
						'restore_verified' => false,
						'restore_full'     => false,
						'failure_reason'   => 'job_timeout',
					],
				]
			),
		],
		'expected' => [
			'screen_state'    => 'failed',
			'screen_message'  => 'The test could not be completed.',
			'restore_message' => 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.',
		],
	],
	'testAFailedJobWithAVerifiedFullRestoreShouldSayTheSettingsAreBack' => [
		'config'   => [
			'job' => $job(
				[
					'state'         => 'final',
					'service_state' => 'failed',
					'error'         => 'finalize_failed',
					'summary'       => [
						'outcome'          => 'failed',
						'restore_verified' => true,
						'restore_full'     => true,
						'failure_reason'   => 'finalize_failed',
					],
				]
			),
		],
		'expected' => [
			'screen_state'    => 'failed',
			'screen_message'  => 'The test could not be completed.',
			'restore_message' => 'Your settings are as they were before the test.',
		],
	],
	'testAJobStoppedAtItsCredentialDeadlineShouldSaySoAndBeFailed' => [
		'config'   => [
			'job' => $job(
				[
					'state'         => 'final',
					'service_state' => 'failed',
					'error'         => 'credential_deadline',
				]
			),
		],
		'expected' => [
			'screen_state'    => 'failed',
			'screen_message'  => 'The test took too long and was stopped before its access to your website expired.',
		],
	],
	'testAnAbandonedJobShouldBeFailedAndAskToCheckTheSettings' => [
		'config'   => [ 'job' => $job( [ 'state' => 'abandoned' ] ) ],
		'expected' => [
			'screen_state'    => 'failed',
			'screen_message'  => 'The test could not be completed.',
			'restore_message' => 'We could not confirm your settings were put back after the test. Please check your WP Rocket settings.',
		],
	],
	'testAnAbandonedJobThePluginRestoredShouldSayTheSettingsAreBack' => [
		'config'   => [
			'job' => $job(
				[
					'state'           => 'abandoned',
					'plugin_restored' => 'full',
				]
			),
		],
		'expected' => [
			'screen_state'    => 'failed',
			'restore_message' => 'Your settings are as they were before the test.',
		],
	],
	'testAJobThePluginRestoredPartlyShouldSaySomeSettingsWereChangedByAnother' => [
		'config'   => [
			'job' => $job(
				[
					'state'           => 'final',
					'service_state'   => 'failed',
					'plugin_restored' => 'partial',
				]
			),
		],
		'expected' => [
			'restore_message' => 'Your settings are as they were before the test, except some that another plugin or setting changed.',
		],
	],
	'testAFinalJobWithoutServiceStateOrOutcomeShouldBeFailed' => [
		'config'   => [
			'job' => $job(
				[
					'state'         => 'final',
					'service_state' => '',
				]
			),
		],
		'expected' => [ 'screen_state' => 'failed' ],
	],
	'testShouldAddTheDisplayFields' => [
		'config'   => [
			'job' => [
				'id'      => 'CONFIG--01HZX0000000000000000000AA',
				'started' => 86400,
				'state'   => 'final',
				'step'    => 'done',
				'summary' => [
					'outcome'          => 'improved',
					'restore_verified' => true,
					'restore_full'     => true,
					'enabled'          => 3,
					'disabled'         => 1,
					'failure_reason'   => '',
				],
			],
		],
		'expected' => [
			'started_label'    => '1970-01-02 00:00',
			'state_label'      => 'Finished',
			'summary_text'     => 'Outcome: improved. Site restored: Yes. Enabled: 3, disabled: 1.',
			'log_url_contains' => 'jobs/CONFIG--01HZX0000000000000000000AA/log',
		],
	],
	'testAJobWithoutResultOrServiceIdShouldHaveNoSummaryNorLog' => [
		'config'   => [ 'job' => [ 'id' => '', 'started' => 0, 'state' => 'starting', 'summary' => null ] ],
		'expected' => [
			'summary_text'  => '',
			'log_url'       => '',
			'started_label' => '',
			'state_label'   => 'Starting',
		],
	],
];
