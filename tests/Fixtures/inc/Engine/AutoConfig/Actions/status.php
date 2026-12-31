<?php

use WP_Rocket\Engine\AutoConfig\ClientResult;
use WP_Rocket\Engine\AutoConfig\JobStore;

$job_id  = 'CONFIG--01HZX0000000000000000000AA';
$service = 'https://service.example.com';
$job     = [
	'id'          => $job_id,
	'user_id'     => 7,
	'service_url' => $service,
	'started'     => 1000000,
	'state'       => JobStore::RUNNING,
	'step'        => '',
	'error'       => '',
	'summary'     => null,
];

$lock = [
	'store.lock'   => [
		'times'  => 1,
		'return' => true,
	],
	'store.unlock' => [ 'times' => 1 ],
];

$succeeded = [
	'result' => ClientResult::OK,
	'fields' => [ 'data' => [ 'state' => 'succeeded' ] ],
];

$no_job = [
	'store.active'  => [ 'return' => null ],
	'client.status' => [ 'times' => 0 ],
];

$unreadable = function ( $kind, $http ) use ( $job_id, $job, $lock ) {
	return [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => array_merge(
				$lock,
				[
					'store.get'           => [
						'with'   => [ $job_id ],
						'return' => $job,
					],
					'client.status'       => [
						'return' => [
							'result' => $kind,
							'fields' => [
								'http_status' => $http,
								'message'     => 'Plain message.',
							],
						],
					],
					'store.apply_status'  => [ 'times' => 0 ],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [],
					],
					'credentials.revoke'  => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'   => false,
			'code'      => $kind,
			'message'   => 'Plain message.',
			'job.state' => JobStore::RUNNING,
		],
	];
};

return [
	'testStatusWithoutAJobShouldSayThereIsNone with an empty id'                => [
		'config'   => [
			'job_id' => '',
			'mocks'  => $no_job,
		],
		'expected' => [ 'code' => 'no_job' ],
	],
	'testStatusWithoutAJobShouldSayThereIsNone with an invalid id'              => [
		'config'   => [
			'job_id' => 'not a job id',
			'mocks'  => $no_job,
		],
		'expected' => [ 'code' => 'no_job' ],
	],
	'testAMoveToFinalShouldRevokeOnce'                                           => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => array_merge(
				$lock,
				[
					'store.get'           => [
						'with'   => [ $job_id ],
						'return' => $job,
					],
					'client.status'       => [
						'times'  => 1,
						'with'   => [ $service, $job_id, 'read-token' ],
						'return' => $succeeded,
					],
					'store.apply_status'  => [
						'times'  => 1,
						'with'   => [ $job_id, [ 'state' => 'succeeded' ] ],
						'return' => true,
					],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [],
					],
					'credentials.revoke'  => [ 'times' => 1 ],
					'restorer.settle'     => [
						'times'  => 1,
						'with'   => [ $job ],
						'return' => 'changed',
					],
				]
			),
		],
		'expected' => [ 'success' => true ],
	],
	'testTheJobOfAnAnswerShouldCarryTheSaveableFlag'                             => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => array_merge(
				$lock,
				[
					'store.get'           => [ 'return' => array_merge( $job, [ 'state' => JobStore::FINAL ] ) ],
					'client.status'       => [ 'return' => $succeeded ],
					'store.apply_status'  => [ 'return' => false ],
					'store.abandon_stale' => [ 'return' => [] ],
					'store.is_saveable'   => [ 'return' => true ],
					'restorer.settle'     => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'      => true,
			'job.saveable' => true,
		],
	],
	'testRefreshingAFinalJobShouldNotRevoke'                                     => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => array_merge(
				$lock,
				[
					'store.get'           => [ 'return' => array_merge( $job, [ 'state' => JobStore::FINAL ] ) ],
					'client.status'       => [ 'return' => $succeeded ],
					'store.apply_status'  => [
						'times'  => 1,
						'return' => false,
					],
					'store.abandon_stale' => [ 'return' => [] ],
					'credentials.revoke'  => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [ 'success' => true ],
	],
	'testAnOlderAnswerShouldNotOverwriteAJobAnotherRequestJustFinished'          => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => array_merge(
				$lock,
				[
					'store.get'           => [
						'with'   => [ $job_id ],
						'return' => array_merge( $job, [ 'state' => JobStore::FINAL ] ),
					],
					'client.status'       => [
						'times'  => 1,
						'return' => [
							'result' => ClientResult::OK,
							'fields' => [ 'data' => [ 'state' => 'running', 'step' => 'old' ] ],
						],
					],
					'store.apply_status'  => [ 'times' => 0 ],
					'store.abandon_stale' => [ 'return' => [] ],
					'credentials.revoke'  => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [ 'success' => true ],
	],
	'testAJobThatVanishedWhileAskingShouldNotBeApplied'                          => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => array_merge(
				$lock,
				[
					'store.get'           => [
						'with'    => [ $job_id ],
						'returns' => [ $job, null ],
					],
					'client.status'       => [
						'times'  => 1,
						'return' => $succeeded,
					],
					'store.apply_status'  => [ 'times' => 0 ],
					'store.abandon_stale' => [ 'return' => [] ],
					'store.active'        => [ 'return' => null ],
					'credentials.revoke'  => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [],
	],
	'testAStatusThatCannotBeReadShouldKeepTheJobActiveAndNeverRevoke with 404'              => $unreadable( ClientResult::NOT_FOUND, 404 ),
	'testAStatusThatCannotBeReadShouldKeepTheJobActiveAndNeverRevoke with 400'              => $unreadable( ClientResult::INVALID, 400 ),
	'testAStatusThatCannotBeReadShouldKeepTheJobActiveAndNeverRevoke with too large'        => $unreadable( ClientResult::TOO_LARGE, 200 ),
	'testAStatusThatCannotBeReadShouldKeepTheJobActiveAndNeverRevoke with invalid response' => $unreadable( ClientResult::INVALID_RESPONSE, 200 ),
	'testAStatusThatCannotBeReadShouldKeepTheJobActiveAndNeverRevoke with network error'    => $unreadable( ClientResult::ERROR, 0 ),
	'testAStatusThatCannotBeReadShouldKeepTheJobActiveAndNeverRevoke with timeout'          => $unreadable( ClientResult::TIMEOUT, 0 ),
	'testAJobTooOldShouldBeAbandonedAndRevokedWhateverTheServiceAnswered'        => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => array_merge(
				$lock,
				[
					'store.get'           => [ 'return' => $job ],
					'client.status'       => [
						'return' => [
							'result' => ClientResult::NOT_FOUND,
							'fields' => [ 'message' => 'Gone.' ],
						],
					],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [ $job ],
					],
					'credentials.revoke'  => [ 'times' => 1 ],
					'restorer.settle'     => [
						'times'  => 1,
						'with'   => [ $job ],
					],
				]
			),
		],
		'expected' => [],
	],
	'testABusyLockShouldShowTheServiceAnswerAndSaveNothing'                      => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => [
				'store.get'           => [ 'return' => $job ],
				'client.status'       => [
					'return' => [
						'result' => ClientResult::OK,
						'fields' => [ 'data' => [ 'state' => 'running', 'step' => 'x' ] ],
					],
				],
				'store.lock'          => [
					'times'  => 1,
					'return' => false,
				],
				'store.unlock'        => [ 'times' => 0 ],
				'store.apply_status'  => [ 'times' => 0 ],
				'store.abandon_stale' => [ 'times' => 0 ],
				'credentials.revoke'  => [ 'times' => 0 ],
			],
		],
		'expected' => [
			'code'             => 'busy',
			'service'          => [ 'state' => 'running', 'step' => 'x' ],
			'message_contains' => 'Refresh',
		],
	],
	'testAJobStillStartingHasNoServiceIdSoTheServiceIsNotAsked'                  => [
		'config'   => [
			'job_id' => '',
			'mocks'  => array_merge(
				$lock,
				[
					'store.active'        => [ 'return' => array_merge( $job, [ 'id' => '', 'state' => JobStore::STARTING ] ) ],
					'client.status'       => [ 'times' => 0 ],
					'store.apply_status'  => [ 'times' => 0 ],
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [ array_merge( $job, [ 'id' => '', 'state' => JobStore::STARTING ] ) ],
					],
					'store.get'           => [
						'with'   => [ '' ],
						'return' => null,
					],
					'credentials.revoke'  => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [ 'code' => 'not_started' ],
	],
	'testWithoutATokenNothingIsSentAndTheJobIsKept'                              => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => array_merge(
				$lock,
				[
					'store.get'           => [
						'with'   => [ $job_id ],
						'return' => $job,
					],
					'token.for_read'      => [
						'times'  => 1,
						'with'   => [ 7 ],
						'return' => [
							'wp_error' => [
								'code'    => 'auto_config_issuer_unreachable',
								'message' => 'wp-rocket.me could not be reached. Try again in a few minutes.',
							],
						],
					],
					'client.status'       => [ 'times' => 0 ],
					'store.apply_status'  => [ 'times' => 0 ],
					'store.abandon_stale' => [ 'return' => [] ],
					'credentials.revoke'  => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success' => false,
			'code'    => ClientResult::REFUSED,
			'message' => 'wp-rocket.me could not be reached. Try again in a few minutes.',
		],
	],
];
