<?php

use WP_Rocket\Engine\AutoConfig\ClientResult;

$job_id  = 'CONFIG--01HZX0000000000000000000AA';
$service = 'https://service.example.com';
$job     = [
	'id'          => $job_id,
	'user_id'     => 7,
	'service_url' => $service,
	'started'     => 1000000,
	'state'       => 'running',
	'step'        => '',
	'error'       => '',
	'summary'     => null,
];

// Taken twice: to settle the stale jobs, then to settle the settings copy.
$lock = [
	'store.lock'   => [
		'times'  => 2,
		'return' => true,
	],
	'store.unlock' => [ 'times' => 2 ],
];

$succeeded = [
	'result' => ClientResult::OK,
	'fields' => [ 'data' => [ 'state' => 'succeeded' ] ],
];

$other_id = 'CONFIG--01HZX0000000000000000000BB';
$other    = array_merge( $job, [ 'id' => $other_id ] );

$running = [
	'result' => ClientResult::OK,
	'fields' => [ 'data' => [ 'state' => 'running' ] ],
];

return [
	'testTheSettingsPageShouldDoNothingWithoutAStaleJob'                 => [
		'config'   => [
			'mocks' => [
				'store.stale_jobs'    => [
					'times'  => 1,
					'return' => [],
				],
				'client.status'            => [ 'times' => 0 ],
				'store.lock'               => [
					'times'  => 1,
					'return' => true,
				],
				'store.unlock'             => [ 'times' => 1 ],
				'store.abandon_stale'      => [ 'times' => 0 ],
				'credentials.revoke'       => [ 'times' => 0 ],
				'restorer.settle'          => [ 'times' => 0 ],
				'restorer.settle_snapshot' => [ 'times' => 1 ],
			],
		],
		'expected' => [ 'changed' => false ],
	],
	'testNoCopyShouldTakeNoLockAndScheduleNothing'                       => [
		'config'   => [
			'mocks' => [
				'store.stale_jobs'         => [ 'return' => [] ],
				'snapshot.exists'          => [
					'times'  => 1,
					'return' => false,
				],
				'store.lock'               => [ 'times' => 0 ],
				'store.unlock'             => [ 'times' => 0 ],
				'restorer.settle_snapshot' => [ 'times' => 0 ],
				'restorer.schedule_at'     => [ 'times' => 0 ],
			],
		],
		'expected' => [
			'changed' => false,
			'cleared' => 0,
		],
	],
	'testNoCopyLeftAfterTheStaleJobsShouldNotTakeTheLockAgain'           => [
		'config'   => [
			'mocks' => [
				'store.stale_jobs'         => [ 'return' => [ $job ] ],
				'client.status'            => [ 'return' => [ 'result' => ClientResult::NOT_FOUND ] ],
				'store.lock'               => [
					'times'  => 1,
					'return' => true,
				],
				'store.unlock'             => [ 'times' => 1 ],
				'store.abandon_stale'      => [ 'return' => [ $job ] ],
				'credentials.revoke'       => [ 'times' => 1 ],
				'restorer.settle'          => [
					'times'  => 1,
					'return' => 'changed',
				],
				'snapshot.exists'          => [ 'return' => false ],
				'restorer.settle_snapshot' => [ 'times' => 0 ],
				'restorer.schedule_at'     => [ 'times' => 0 ],
			],
		],
		'expected' => [
			'changed' => true,
			'cleared' => 0,
		],
	],
	'testABusyLockWithoutACopyShouldScheduleNothing'                     => [
		'config'   => [
			'mocks' => [
				'store.stale_jobs'         => [ 'return' => [ $job ] ],
				'client.status'            => [ 'return' => $succeeded ],
				'store.lock'               => [
					'times'  => 1,
					'return' => false,
				],
				'store.unlock'             => [ 'times' => 0 ],
				'snapshot.exists'          => [ 'return' => false ],
				'restorer.settle_snapshot' => [ 'times' => 0 ],
				'restorer.schedule_at'     => [ 'times' => 0 ],
			],
		],
		'expected' => [
			'changed' => false,
			'cleared' => 0,
		],
	],
	'testARestoreOfTheKeptCopyThatChangedTheRowShouldSaySo'              => [
		'config'   => [
			'mocks' => [
				'store.stale_jobs'         => [ 'return' => [] ],
				'store.lock'               => [
					'times'  => 1,
					'return' => true,
				],
				'store.unlock'             => [ 'times' => 1 ],
				'restorer.settle_snapshot' => [
					'times'  => 1,
					'return' => 'changed',
				],
			],
		],
		'expected' => [ 'changed' => true ],
	],
	'testAKeptCopyThatCouldNotBeRestoredShouldNotSayChanged'             => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'         => [ 'return' => [ $job ] ],
					'client.status'            => [ 'return' => [ 'result' => ClientResult::NOT_FOUND ] ],
					'store.abandon_stale'      => [ 'return' => [ $job ] ],
					'credentials.revoke'       => [ 'times' => 1 ],
					'restorer.settle'          => [
						'times'  => 1,
						'with'   => [ $job ],
						'return' => 'failed',
					],
					'restorer.settle_snapshot' => [
						'times'  => 1,
						'return' => 'failed',
					],
				]
			),
		],
		'expected' => [ 'changed' => false ],
	],
	'testAJobAbandonedHereShouldHaveItsCopyRestoredAfterTheRevoke'       => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ $job ] ],
					'client.status'       => [ 'return' => $running ],
					'store.get'           => [ 'return' => $job ],
					'store.apply_status'  => [ 'return' => false ],
					'store.abandon_stale' => [ 'return' => [ array_merge( $job, [ 'state' => 'abandoned' ] ) ] ],
					'credentials.revoke'  => [ 'times' => 1 ],
					'restorer.settle'     => [
						'times'  => 1,
						'with'   => [ array_merge( $job, [ 'state' => 'abandoned' ] ) ],
						'return' => 'changed',
					],
				]
			),
		],
		'expected' => [ 'changed' => true ],
	],
	'testTheSettingsPageShouldSkipQuietlyWhenTheLockIsBusy'              => [
		'config'   => [
			'mocks' => [
				'store.stale_jobs'    => [ 'return' => [ $job ] ],
				'client.status'       => [
					'times'  => 1,
					'return' => $succeeded,
				],
				'store.lock'               => [
					'times'  => 2,
					'return' => false,
				],
				'store.apply_status'       => [ 'times' => 0 ],
				'store.abandon_stale'      => [ 'times' => 0 ],
				'store.unlock'             => [ 'times' => 0 ],
				'restorer.settle_snapshot' => [ 'times' => 0 ],
				'restorer.schedule_at'     => [ 'times' => 1 ],
			],
		],
		'expected' => [ 'changed' => false ],
	],
	'testAStaleJobTheServiceFinishedShouldBecomeFinalNotAbandoned'       => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ $job ] ],
					'client.status'       => [
						'times'  => 1,
						'with'   => [ $service, $job_id, 'read-token' ],
						'return' => $succeeded,
					],
					'store.get'           => [
						'with'   => [ $job_id ],
						'return' => $job,
					],
					'store.apply_status'  => [
						'times'  => 1,
						'with'   => [ $job_id, [ 'state' => 'succeeded' ] ],
						'return' => true,
					],
					'credentials.revoke'  => [ 'times' => 1 ],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [],
					],
				]
			),
		],
		'expected' => [],
	],
	'testAStaleJobShouldBeAskedAboutAsTheUserWhoStartedIt'               => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ array_merge( $job, [ 'user_id' => 8 ] ) ] ],
					'token.for_read'      => [
						'times'  => 1,
						'with'   => [ 8, 'editor' ],
						'return' => 'editor-token',
					],
					'client.status'       => [
						'times'  => 1,
						'with'   => [ $service, $job_id, 'editor-token' ],
						'return' => $succeeded,
					],
					'store.get'           => [
						'with'   => [ $job_id ],
						'return' => $job,
					],
					'store.apply_status'  => [
						'times'  => 1,
						'return' => true,
					],
					'credentials.revoke'  => [ 'times' => 1 ],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [],
					],
				]
			),
		],
		'expected' => [],
	],
	'testAStaleJobOfADeletedUserShouldBeAskedAboutAsTheCurrentUser'     => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ array_merge( $job, [ 'user_id' => 99 ] ) ] ],
					'token.for_read'      => [
						'times'  => 1,
						'with'   => [ 7 ],
						'return' => 'read-token',
					],
					'client.status'       => [
						'times'  => 1,
						'with'   => [ $service, $job_id, 'read-token' ],
						'return' => $succeeded,
					],
					'store.get'           => [
						'with'   => [ $job_id ],
						'return' => $job,
					],
					'store.apply_status'  => [
						'times'  => 1,
						'return' => true,
					],
					'credentials.revoke'  => [ 'times' => 1 ],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [],
					],
				]
			),
		],
		'expected' => [],
	],
	'testTwoStaleJobsOfTheSameUserShouldAskForOneToken'                  => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ $job, $other ] ],
					'token.for_read'      => [
						'times'  => 1,
						'with'   => [ 7, 'admin' ],
						'return' => 'read-token',
					],
					'client.status'       => [
						'times'   => 2,
						'returns' => [ $succeeded, [ 'result' => ClientResult::NOT_FOUND ] ],
					],
					'store.get'           => [ 'return' => $job ],
					'store.apply_status'  => [
						'times'  => 1,
						'return' => true,
					],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [ $other ],
					],
					'credentials.revoke'  => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [],
	],
	'testAStaleJobTheServiceStillRunsShouldBeAbandonedAndRevoke'         => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ $job ] ],
					'client.status'       => [
						'times'  => 1,
						'return' => $running,
					],
					'store.get'           => [ 'return' => $job ],
					'store.apply_status'  => [
						'times'  => 1,
						'return' => false,
					],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [ $job ],
					],
					'credentials.revoke'  => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [],
	],
	'testAStaleJobTheServiceCannotAnswerShouldBeAbandonedAndRevoke'      => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ $job ] ],
					'client.status'       => [
						'times'  => 1,
						'return' => [ 'result' => ClientResult::NOT_FOUND ],
					],
					'store.apply_status'  => [ 'times' => 0 ],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [ $job ],
					],
					'credentials.revoke'  => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [],
	],
	'testAStaleJobWithoutAServiceIdShouldBeAbandonedWithoutAskingTheService' => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ array_merge( $job, [ 'id' => '' ] ) ] ],
					'client.status'       => [ 'times' => 0 ],
					'store.apply_status'  => [ 'times' => 0 ],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [ $job ],
					],
					'credentials.revoke'  => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [],
	],
	'testTheSettingsPageShouldNotRevokeWhenNothingWasAbandoned'          => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ $job ] ],
					'client.status'       => [ 'return' => [ 'result' => ClientResult::NOT_FOUND ] ],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [],
					],
					'credentials.revoke'  => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [],
	],
	'testAnAnswerForAJobAnotherRequestAlreadyAbandonedShouldOnlyRefreshItAndNotRevoke' => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ $job ] ],
					'client.status'       => [ 'return' => $succeeded ],
					'store.get'           => [ 'return' => array_merge( $job, [ 'state' => 'abandoned' ] ) ],
					'store.apply_status'  => [
						'times'  => 1,
						'return' => false,
					],
					'store.abandon_stale' => [ 'return' => [] ],
					'credentials.revoke'  => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [],
	],
	'testAJobThatVanishedWhileAskingShouldNotBeApplied'                  => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ $job ] ],
					'client.status'       => [ 'return' => $succeeded ],
					'store.get'           => [ 'return' => null ],
					'store.apply_status'  => [ 'times' => 0 ],
					'store.abandon_stale' => [ 'return' => [] ],
					'credentials.revoke'  => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [],
	],
	'testAnAnswerWithoutAKnownStateShouldLeaveTheJobToBeAbandoned'       => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ $job ] ],
					'client.status'       => [
						'return' => [
							'result' => ClientResult::OK,
							'fields' => [ 'data' => [ 'state' => 'weird' ] ],
						],
					],
					'store.get'           => [ 'return' => $job ],
					'store.apply_status'  => [
						'times'  => 1,
						'return' => false,
					],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [ $job ],
					],
					'credentials.revoke'  => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [],
	],
	'testTwoStaleJobsShouldApplyTheFinishedOneAndRevokeOnlyOnce'         => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ $job, $other ] ],
					'client.status'       => [
						'times'   => 2,
						'returns' => [ $succeeded, [ 'result' => ClientResult::NOT_FOUND ] ],
					],
					'store.get'           => [ 'return' => $job ],
					'store.apply_status'  => [
						'times'  => 1,
						'return' => true,
					],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [ $other ],
					],
					'credentials.revoke'  => [ 'times' => 1 ],
					'restorer.settle'     => [ 'times' => 2 ],
				]
			),
		],
		'expected' => [],
	],
	'testTheServiceShouldNotBeAskedAgainAfterItCouldNotAnswer'           => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.stale_jobs'    => [ 'return' => [ $job, $other ] ],
					'client.status'       => [
						'times'  => 1,
						'return' => [ 'result' => ClientResult::TIMEOUT ],
					],
					'store.apply_status'  => [ 'times' => 0 ],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [ $job, $other ],
					],
					'credentials.revoke'  => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [],
	],
];
