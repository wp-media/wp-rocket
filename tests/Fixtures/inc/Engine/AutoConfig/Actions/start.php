<?php

use WP_Rocket\Engine\AutoConfig\ClientResult;
use WP_Rocket\Engine\AutoConfig\JobStore;

$job_id  = 'CONFIG--01HZX0000000000000000000AA';
$other   = 'CONFIG--01HZX0000000000000000000BB';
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
$starting = array_merge( $job, [ 'state' => JobStore::STARTING, 'id' => '' ] );
$ref      = '0f8fad5b-d9cb-469f-a165-70867728950e';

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

$lock = [
	'store.lock'   => [
		'times'  => 1,
		'return' => true,
	],
	'store.unlock' => [ 'times' => 1 ],
];

// A start going up to the call of the service, the job the start saved being the active one afterwards: the
// settings are copied under the job's ref and the restore event set at once, then the job is saved, then the password.
$until_the_call = function ( $active_after = null ) use ( $lock, $service, $targets, $ref ) {
	return array_merge(
		$lock,
		[
			'store.abandon_stale'     => [
				'times'  => 1,
				'return' => [],
			],
			'store.active'            => [ 'returns' => [ null, $active_after ] ],
			'restorer.clear_leftover' => [
				'times'  => 1,
				'return' => true,
			],
			'snapshot.take'           => [
				'times'   => 1,
				'with'    => [ $ref, \Mockery::type( 'int' ) ],
				'return'  => true,
				'ordered' => true,
			],
			'restorer.schedule_at'    => [
				'times'   => 1,
				'with'    => [ \Mockery::type( 'int' ) ],
				'ordered' => true,
			],
			'selector.select'         => [
				'times'   => 1,
				'return'  => $targets,
				'ordered' => true,
			],
			'store.save_starting'     => [
				'times'   => 1,
				'with'    => [ 7, $service, \Mockery::type( 'int' ), $targets, $ref ],
				'ordered' => true,
			],
			'token.for_start'         => [
				'times'   => 1,
				'with'    => [ 7 ],
				'return'  => 'the password',
				'ordered' => true,
			],
		]
	);
};

$ok = function ( $id ) {
	return [
		'result' => ClientResult::OK,
		'fields' => [ 'job_id' => $id ],
	];
};

$failed = function ( $kind, $fields, $options = [], $retry_after = 0 ) use ( $until_the_call ) {
	return [
		'config'   => [
			'mocks' => array_merge(
				$until_the_call(),
				[
					'client.start'        => [
						'times'  => 1,
						'return' => [
							'result' => $kind,
							'fields' => $fields,
						],
					],
					'credentials.revoke_user' => [
						'times' => 1,
						'with'  => [ 7 ],
					],
					'credentials.revoke'      => [ 'times' => 0 ],
					'store.drop_starting'     => [ 'times' => 1 ],
					'store.set_running'       => [ 'times' => 0 ],
					'restorer.discard'        => [ 'times' => 1 ],
					// A 400 may be seal_key_unknown after a key rotation: only then is the cached wrap key dropped.
					'token.forget_wrap_key'   => [ 'times' => ClientResult::INVALID === $kind ? 1 : 0 ],
				]
			),
		],
		'expected' => [
			'success'         => false,
			'code'            => $kind,
			'message'         => $fields['message'],
			'service_options' => $options,
			'retry_after'     => $retry_after,
		],
	];
};

// A first start whose answer leaves it unknown whether the service created the job: kept, as after a timeout.
$unknown = function ( $kind, $fields ) use ( $until_the_call, $starting ) {
	return [
		'config'   => [
			'mocks' => array_merge(
				$until_the_call( $starting ),
				[
					'client.start'            => [
						'times'  => 1,
						'return' => [
							'result' => $kind,
							'fields' => $fields,
						],
					],
					'credentials.revoke_user' => [ 'times' => 0 ],
					'credentials.revoke'      => [ 'times' => 0 ],
					'store.drop_starting'     => [ 'times' => 0 ],
					'store.set_running'       => [ 'times' => 0 ],
					'restorer.discard'        => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'          => false,
			'code'             => $kind,
			'message_contains' => 'Press Start again to find it',
			'job.state'        => JobStore::STARTING,
		],
	];
};

$context = [
	'startedBy' => [
		'userId' => 7,
		'role'   => 'administrator',
	],
	'versions'  => [ 'wordpress' => '6.8.1' ],
];

$refused = function ( array $fields ) {
	return [
		'result' => ClientResult::INVALID,
		'fields' => [
			'http_status' => 400,
			'message'     => 'The service refused the request (400).',
			'data'        => [ 'error_fields' => $fields ],
		],
	];
};

$conflict_without_usable_id = function ( $id ) use ( $until_the_call ) {
	return [
		'config'   => [
			'mocks' => array_merge(
				$until_the_call(),
				[
					'client.start'          => [
						'times'  => 1,
						'return' => [
							'result' => ClientResult::CONFLICT,
							'fields' => [
								'http_status' => 409,
								'job_id'      => $id,
								'message'     => 'Already running.',
							],
						],
					],
					'credentials.revoke_user' => [
						'times' => 1,
						'with'  => [ 7 ],
					],
					'credentials.revoke'      => [ 'times' => 0 ],
					'store.track_existing'  => [
						'times'  => 1,
						'with'   => [ $id ],
						'return' => false,
					],
					'store.drop_starting'   => [ 'times' => 1 ],
					'restorer.discard'      => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [
			'code' => ClientResult::CONFLICT,
			'job'  => null,
		],
	];
};

// A start pressed again after a timeout whose resend gets no answer about the job: the start and its password are kept.
$retry_without_answer = function ( $kind, $fields ) use ( $lock, $starting, $targets ) {
	return [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale'     => [ 'return' => [] ],
					'store.active'            => [ 'return' => array_merge( $starting, [ 'targets' => $targets ] ) ],
					'token.for_start'         => [
						'times'  => 1,
						'return' => 'the cached token',
					],
					'client.start'            => [
						'times'  => 1,
						'return' => [
							'result' => $kind,
							'fields' => $fields,
						],
					],
					'credentials.revoke_user' => [ 'times' => 0 ],
					'credentials.revoke'      => [ 'times' => 0 ],
					'token.forget'            => [ 'times' => 0 ],
					'store.drop_starting'     => [ 'times' => 0 ],
					'store.set_running'       => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'          => false,
			'code'             => $kind,
			'message_contains' => 'press Start again to find it',
			'job.state'        => JobStore::STARTING,
		],
	];
};

$refused_before_the_lock = [
	'store.lock'       => [ 'times' => 0 ],
	'selector.select'  => [ 'times' => 0 ],
	'token.for_start' => [ 'times' => 0 ],
];

return [
	'testStartShouldBeRefusedWithTheReasonAndTouchNothingWhenUnavailable' => [
		'config'   => [
			'mocks' => [
				'config.is_available'       => [ 'return' => false ],
				'config.unavailable_reason' => [ 'return' => 'Needs HTTPS.' ],
				'store.lock'                => [ 'times' => 0 ],
				'store.save_starting'       => [ 'times' => 0 ],
				'token.for_start'          => [ 'times' => 0 ],
				'client.start'              => [ 'times' => 0 ],
			],
		],
		'expected' => [
			'success' => false,
			'code'    => 'unavailable',
			'message' => 'Needs HTTPS.',
		],
	],
	'testStartShouldGiveAnEmptyMessageWhenOnlyTheAddressIsUnusable'       => [
		'config'   => [
			'mocks' => [
				'config.is_available'         => [ 'return' => false ],
				'config.unavailable_reason'   => [ 'return' => '' ],
				'store.lock'                  => [ 'times' => 0 ],
			],
		],
		'expected' => [
			'code'    => 'unavailable',
			'message' => '',
		],
	],
	'testStartShouldRefuseAnEmptyOptionListBeforeTheLockAndChooseNoPages' => [
		'config'   => [
			'mocks' => array_merge(
				$refused_before_the_lock,
				[
					'option_list.get_prefill_options' => [ 'return' => [] ],
				]
			),
		],
		'expected' => [
			'success' => false,
			'code'    => 'invalid_options',
		],
	],
	'testABusyLockShouldSaveNothingAndSayToTryAgain'                      => [
		'config'   => [
			'mocks' => [
				'store.lock'          => [
					'times'  => 1,
					'return' => false,
				],
				'store.unlock'        => [ 'times' => 0 ],
				'selector.select'     => [ 'times' => 0 ],
				'store.save_starting' => [ 'times' => 0 ],
				'token.for_start'    => [ 'times' => 0 ],
			],
		],
		'expected' => [
			'code'             => 'busy',
			'message_contains' => 'try again',
		],
	],
	'testStartShouldBeRefusedWhileAJobIsActive'                           => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [],
					],
					'store.active'            => [
						'times'  => 1,
						'return' => $job,
					],
					'restorer.clear_leftover' => [ 'times' => 0 ],
					'snapshot.take'           => [ 'times' => 0 ],
					'selector.select'     => [ 'times' => 0 ],
					'store.save_starting' => [ 'times' => 0 ],
					'token.for_start'    => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'code' => 'active',
			'job'  => array_merge( $job, [ 'saveable' => false ] ),
		],
	],
	'testAJobAbandonedAtStartShouldRevokeOnce'                            => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [ $job ],
					],
					'restorer.settle'     => [
						'times'  => 1,
						'with'   => [ $job ],
						'return' => 'done',
					],
					'store.active'        => [ 'returns' => [ null, $starting ] ],
					'store.save_starting' => [ 'times' => 1 ],
					'token.for_start'    => [
						'times'  => 1,
						'return' => 'pw',
					],
					'client.start'        => [
						'times'  => 1,
						'return' => [ 'result' => ClientResult::TIMEOUT ],
					],
					'credentials.revoke'  => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [],
	],
	'testAStaleJobTheServiceFinishedShouldBeSettledBeforeTheStartAndRevokeOnce' => [
		'config'   => [
			'mocks' => array_merge(
				$until_the_call(),
				[
					'store.stale_jobs'    => [
						'times'  => 1,
						'return' => [ $job ],
					],
					// The settle takes the lock once, then the start takes it.
					'store.lock'          => [
						'times'  => 2,
						'return' => true,
					],
					'store.unlock'        => [ 'times' => 2 ],
					'store.abandon_stale' => [
						'times'  => 2,
						'return' => [],
					],
					'client.status'       => [
						'times'  => 1,
						'with'   => [ $service, $job_id, 'read-token' ],
						'return' => [
							'result' => ClientResult::OK,
							'fields' => [ 'data' => [ 'state' => 'succeeded' ] ],
						],
					],
					'store.apply_status'  => [
						'times'  => 1,
						'with'   => [ $job_id, [ 'state' => 'succeeded' ] ],
						'return' => true,
					],
					'credentials.revoke'  => [ 'times' => 1 ],
					'client.start'        => [
						'times'  => 1,
						'return' => $ok( $other ),
					],
					'store.set_running'   => [ 'return' => true ],
					'store.get'           => [
						'returns' => [ $job, array_merge( $job, [ 'id' => $other ] ) ],
					],
				]
			),
		],
		'expected' => [
			'success' => true,
			'code'    => 'started',
			'job.id'  => $other,
		],
	],
	'testABusyLockWhileSettlingAStaleJobShouldAnswerBusyAndAbandonNothing' => [
		'config'   => [
			'mocks' => [
				'store.stale_jobs'    => [ 'return' => [ $job ] ],
				'client.status'       => [
					'times'  => 1,
					'return' => [
						'result' => ClientResult::OK,
						'fields' => [ 'data' => [ 'state' => 'succeeded' ] ],
					],
				],
				'store.lock'          => [
					'times'  => 1,
					'return' => false,
				],
				'store.unlock'        => [ 'times' => 0 ],
				'store.apply_status'  => [ 'times' => 0 ],
				'store.abandon_stale' => [ 'times' => 0 ],
				'store.save_starting' => [ 'times' => 0 ],
				'token.for_start'    => [ 'times' => 0 ],
				'client.start'        => [ 'times' => 0 ],
			],
		],
		'expected' => [
			'code'             => 'busy',
			'message_contains' => 'try again',
		],
	],
	'testALeftoverCopyThatCannotBePutBackShouldRefuseTheStart'           => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale'     => [ 'return' => [] ],
					'store.active'            => [ 'return' => null ],
					'restorer.clear_leftover' => [
						'times'  => 1,
						'return' => false,
					],
					'snapshot.take'           => [ 'times' => 0 ],
					'selector.select'         => [ 'times' => 0 ],
					'store.save_starting'     => [ 'times' => 0 ],
					'token.for_start'         => [ 'times' => 0 ],
					'client.start'            => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success' => false,
			'code'    => 'restore_failed',
			'message' => 'The test could not start because the settings saved before your last test could not be put back. Check your WP Rocket settings and try again. If this keeps happening, contact support.',
		],
	],
	'testSettingsThatCannotBeCopiedShouldRefuseTheStartBeforeThePassword' => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale'     => [ 'return' => [] ],
					'store.active'            => [ 'return' => null ],
					'restorer.clear_leftover' => [ 'return' => true ],
					'snapshot.take'           => [
						'times'  => 1,
						'return' => false,
					],
					'store.save_starting'     => [ 'times' => 0 ],
					'restorer.schedule_at'    => [ 'times' => 0 ],
					'token.for_start'         => [ 'times' => 0 ],
					'client.start'            => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success' => false,
			'code'    => 'snapshot_failed',
			'message' => 'The test could not start because your current settings could not be saved first. Try again in a moment.',
		],
	],
	'testStartShouldSendTheChosenPagesAndTheOptionListAndKeepTheJob'     => [
		'config'   => [
			'mocks' => array_merge(
				$until_the_call(),
				[
					'option_list.get_prefill_options' => [
						'times'  => 1,
						'return' => [ 'minify_css', 'lazyload' ],
					],
					'client.start'        => [
						'times'  => 1,
						'with'   => [ 'admin', 'the password', $targets, [ 'minify_css', 'lazyload' ], [] ],
						'return' => $ok( $job_id ),
					],
					'store.set_running'   => [
						'times'  => 1,
						'with'   => [ $job_id ],
						'return' => true,
					],
					'store.get'           => [
						'with'   => [ $job_id ],
						'return' => $job,
					],
					'credentials.revoke'  => [ 'times' => 0 ],
					'store.drop_starting' => [ 'times' => 0 ],
					'restorer.discard'    => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success' => true,
			'code'    => 'started',
			'job.id'  => $job_id,
		],
	],
	'testAMintErrorShouldDropTheJobAndRevoke'                             => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale' => [ 'return' => [] ],
					'store.active'        => [ 'return' => null ],
					'store.save_starting' => [ 'times' => 1 ],
					'token.for_start'    => [
						'times'  => 1,
						'return' => [
							'wp_error' => [
								'code'    => 'some_error',
								'message' => 'It failed.',
							],
						],
					],
					'credentials.revoke_user' => [
						'times' => 1,
						'with'  => [ 7 ],
					],
					'credentials.revoke'      => [ 'times' => 0 ],
					'store.drop_starting' => [ 'times' => 1 ],
					'restorer.discard'    => [ 'times' => 1 ],
					'client.start'        => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'code'    => 'some_error',
			'message' => 'It failed.',
		],
	],
	'testAMissingConsentShouldAskToReloadAndStartAgain'                    => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale' => [ 'return' => [] ],
					'store.active'        => [ 'return' => null ],
					'store.save_starting' => [ 'times' => 1 ],
					'token.for_start'    => [ 'return' => [ 'wp_error' => [ 'code' => 'auto_config_consent_required' ] ] ],
					'credentials.revoke_user' => [
						'times' => 1,
						'with'  => [ 7 ],
					],
					'credentials.revoke'      => [ 'times' => 0 ],
					'store.drop_starting' => [ 'times' => 1 ],
					'restorer.discard'    => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [ 'message_contains' => 'Reload the page' ],
	],
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with 400 invalid'      => $failed( ClientResult::INVALID, [ 'http_status' => 400, 'message' => 'Refused.', 'options' => [ 'minify_css' ] ], [ 'minify_css' ] ),
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with 401 unauthorized' => $failed( ClientResult::UNAUTHORIZED, [ 'http_status' => 401, 'message' => 'Secret.' ] ),
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with 429 busy'         => $failed( ClientResult::BUSY, [ 'http_status' => 429, 'message' => 'Busy.', 'retry_after' => 30 ], [], 30 ),
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with 503 busy'         => $failed( ClientResult::BUSY, [ 'http_status' => 503, 'message' => 'Down.', 'retry_after' => 60 ], [], 60 ),
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with refused'          => $failed( ClientResult::REFUSED, [ 'message' => 'No license.' ] ),
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with 403 error'        => $failed( ClientResult::ERROR, [ 'http_status' => 403, 'message' => 'Forbidden.' ] ),
	'testAnUnknownOutcomeShouldKeepThePasswordAndTheJob with network error'        => $unknown( ClientResult::ERROR, [ 'message' => 'No route.' ] ),
	'testAnUnknownOutcomeShouldKeepThePasswordAndTheJob with 500 error'            => $unknown( ClientResult::ERROR, [ 'http_status' => 500, 'message' => 'Server error.' ] ),
	'testAnUnknownOutcomeShouldKeepThePasswordAndTheJob with 502 error'            => $unknown( ClientResult::ERROR, [ 'http_status' => 502, 'message' => 'Bad gateway.' ] ),
	'testAnUnknownOutcomeShouldKeepThePasswordAndTheJob with too large'            => $unknown( ClientResult::TOO_LARGE, [ 'http_status' => 201, 'message' => 'Large.' ] ),
	'testAnUnknownOutcomeShouldKeepThePasswordAndTheJob with invalid response'     => $unknown( ClientResult::INVALID_RESPONSE, [ 'http_status' => 201, 'message' => 'Unreadable.' ] ),
	'testAConflictShouldRevokeAndTrackTheExistingJob'                     => [
		'config'   => [
			'mocks' => array_merge(
				$until_the_call(),
				[
					'client.start'         => [
						'times'  => 1,
						'return' => [
							'result' => ClientResult::CONFLICT,
							'fields' => [
								'http_status' => 409,
								'job_id'      => $other,
								'message'     => 'Already running.',
							],
						],
					],
					'credentials.revoke_user' => [
						'times' => 1,
						'with'  => [ 7 ],
					],
					'credentials.revoke'      => [ 'times' => 0 ],
					'store.track_existing' => [
						'times'  => 1,
						'with'   => [ $other ],
						'return' => true,
					],
					'store.drop_starting'  => [ 'times' => 0 ],
					'restorer.discard'     => [ 'times' => 1 ],
					'store.get'            => [
						'with'   => [ $other ],
						'return' => array_merge( $job, [ 'id' => $other, 'user_id' => 0 ] ),
					],
				]
			),
		],
		'expected' => [
			'code'   => ClientResult::CONFLICT,
			'job.id' => $other,
		],
	],
	'testAConflictWithAnUnusableJobIdShouldNotLeaveAStartingJobBehind with no id'      => $conflict_without_usable_id( '' ),
	'testAConflictWithAnUnusableJobIdShouldNotLeaveAStartingJobBehind with bad pattern' => $conflict_without_usable_id( 'not-a-job-id' ),
	'testATimeoutShouldKeepThePasswordAndTheJobAndSayWhenStartIsBack'     => [
		'config'   => [
			'mocks' => array_merge(
				$until_the_call( array_merge( $starting, [ 'started' => 1000000 ] ) ),
				[
					'client.start'        => [
						'times'  => 1,
						'return' => [
							'result' => ClientResult::TIMEOUT,
							'fields' => [ 'message' => 'Unknown.' ],
						],
					],
					'credentials.revoke'  => [ 'times' => 0 ],
					'store.drop_starting' => [ 'times' => 0 ],
					'store.set_running'   => [ 'times' => 0 ],
					'restorer.discard'    => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'code'             => 'timeout',
			'message_contains' => gmdate( 'H:i', 1000000 + 3600 ),
		],
	],
	'testAServiceIdThatCannotBeTrackedShouldKeepThePassword'              => [
		'config'   => [
			'mocks' => array_merge(
				$until_the_call( $starting ),
				[
					'client.start'       => [
						'times'  => 1,
						'return' => $ok( 'weird' ),
					],
					'store.set_running'  => [
						'times'  => 1,
						'with'   => [ 'weird' ],
						'return' => false,
					],
					'credentials.revoke' => [ 'times' => 0 ],
					'restorer.discard'   => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [ 'code' => 'untracked' ],
	],
	'testTheLockShouldBeReleasedEvenWhenTheCallThrows'                    => [
		'config'   => [
			'mocks' => array_merge(
				$until_the_call(),
				[
					'client.start' => [
						'times' => 1,
						'throw' => 'boom',
					],
				]
			),
		],
		'expected' => [ 'exception' => \RuntimeException::class ],
	],
	'testStartShouldForgetTheCachedTokenBeforeAskingForANewOne'          => [
		'config'   => [
			'mocks' => array_merge(
				$until_the_call(),
				[
					'token.forget'      => [
						'times' => 1,
						'with'  => [ 7 ],
					],
					'token.for_start'   => [
						'times'  => 1,
						'with'   => [ 7 ],
						'return' => 'the password',
					],
					'client.start'      => [
						'times'  => 1,
						'with'   => [ 'admin', 'the password', $targets, [ 'lazyload' ], [] ],
						'return' => $ok( $job_id ),
					],
					'store.set_running' => [ 'return' => true ],
					'store.get'         => [ 'return' => $job ],
				]
			),
		],
		'expected' => [ 'success' => true ],
	],
	'testStartAgainAfterATimeoutShouldResendTheCachedTokenAndKeepTheJob'  => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale'     => [ 'return' => [] ],
					'store.active'            => [ 'return' => array_merge( $starting, [ 'targets' => $targets ] ) ],
					'selector.select'         => [ 'times' => 0 ],
					'store.save_starting'     => [ 'times' => 0 ],
					'token.forget'            => [ 'times' => 0 ],
					'token.for_start'         => [
						'times'  => 1,
						'with'   => [ 7 ],
						'return' => 'the cached token',
					],
					'client.start'            => [
						'times'  => 1,
						'with'   => [ 'admin', 'the cached token', $targets, [ 'lazyload' ], [] ],
						'return' => $ok( $job_id ),
					],
					'store.set_running'       => [
						'times'  => 1,
						'with'   => [ $job_id ],
						'return' => true,
					],
					'store.get'               => [ 'return' => $job ],
					'credentials.revoke_user' => [ 'times' => 0 ],
					'credentials.revoke'      => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success' => true,
			'code'    => 'started',
			'job.id'  => $job_id,
		],
	],
	'testStartAgainWhenTheFirstStartNeverArrivedShouldDropItAndRevoke'    => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale'     => [ 'return' => [] ],
					'store.active'            => [ 'return' => array_merge( $starting, [ 'targets' => $targets ] ) ],
					'token.for_start'         => [ 'return' => 'the cached token' ],
					'client.start'            => [
						'times'  => 1,
						'return' => [
							'result' => ClientResult::UNAUTHORIZED,
							'fields' => [
								'http_status' => 401,
								'message'     => 'Refused.',
							],
						],
					],
					'credentials.revoke_user' => [
						'times' => 1,
						'with'  => [ 7 ],
					],
					'token.forget'            => [
						'times' => 1,
						'with'  => [ 7 ],
					],
					'store.drop_starting'     => [ 'times' => 1 ],
					'restorer.discard'        => [ 'times' => 1 ],
					'store.set_running'       => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success' => false,
			'code'    => 'start_lost',
		],
	],
	'testStartAgainWithoutATokenShouldKeepThePendingStart'                => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale'     => [ 'return' => [] ],
					'store.active'            => [ 'return' => array_merge( $starting, [ 'targets' => $targets ] ) ],
					'token.for_start'         => [
						'return' => [
							'wp_error' => [
								'code'    => 'auto_config_issuer_unreachable',
								'message' => 'Unreachable.',
							],
						],
					],
					'client.start'            => [ 'times' => 0 ],
					'store.drop_starting'     => [ 'times' => 0 ],
					'credentials.revoke_user' => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'          => false,
			'message_contains' => 'could not be reached',
		],
	],
	'testStartAgainGettingNoAnswerShouldKeepThePendingStart with 429 busy'      => $retry_without_answer( ClientResult::BUSY, [ 'http_status' => 429, 'message' => 'Busy.', 'retry_after' => 30 ] ),
	'testStartAgainGettingNoAnswerShouldKeepThePendingStart with 503 busy'      => $retry_without_answer( ClientResult::BUSY, [ 'http_status' => 503, 'message' => 'Down.' ] ),
	'testStartAgainGettingNoAnswerShouldKeepThePendingStart with network error' => $retry_without_answer( ClientResult::ERROR, [ 'message' => 'No route.' ] ),
	'testStartAgainGettingNoAnswerShouldKeepThePendingStart with refused'       => $retry_without_answer( ClientResult::REFUSED, [ 'message' => 'Not sent.' ] ),
	'testStartAgainGettingNoAnswerShouldKeepThePendingStart with bad answer'    => $retry_without_answer( ClientResult::INVALID_RESPONSE, [ 'http_status' => 201, 'message' => 'Unreadable.' ] ),
	'testStartAgainWithoutTheCachedTokenShouldNotMintANewPassword'        => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale'     => [ 'return' => [] ],
					'store.active'            => [ 'return' => array_merge( $starting, [ 'targets' => $targets ] ) ],
					'token.has_cached_start'  => [
						'times'  => 1,
						'with'   => [ 7 ],
						'return' => false,
					],
					'token.for_start'         => [ 'times' => 0 ],
					'token.forget'            => [ 'times' => 0 ],
					'client.start'            => [ 'times' => 0 ],
					'credentials.revoke_user' => [ 'times' => 0 ],
					'store.drop_starting'     => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'          => false,
			'code'             => 'start_expired',
			'message_contains' => 'Start is available again at 14:46',
			'job.state'        => JobStore::STARTING,
		],
	],
	'testStartWithoutConsentShouldTouchNothingEvenWithACachedToken'       => [
		'config'   => [
			'mocks' => array_merge(
				$refused_before_the_lock,
				[
					'credentials.has_consent' => [
						'times'  => 1,
						'with'   => [ 7 ],
						'return' => false,
					],
					'store.stale_jobs'        => [ 'times' => 0 ],
					'client.start'            => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'          => false,
			'code'             => 'auto_config_consent_required',
			'message_contains' => 'Reload the page',
		],
	],
	'testAPendingStartOfAnotherUserShouldStillBlockTheStart'              => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale' => [ 'return' => [] ],
					'store.active'        => [ 'return' => array_merge( $starting, [ 'user_id' => 8 ] ) ],
					'token.for_start'     => [ 'times' => 0 ],
					'client.start'        => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [ 'code' => 'active' ],
	],
	'testASiteBusyWithAnotherLicenseShouldRevokeThisUserAndDropTheJob'    => [
		'config'   => [
			'mocks' => array_merge(
				$until_the_call(),
				[
					'client.start'            => [
						'return' => [
							'result' => ClientResult::SITE_BUSY,
							'fields' => [
								'http_status' => 409,
								'message'     => 'Another license.',
							],
						],
					],
					'credentials.revoke_user' => [
						'times' => 1,
						'with'  => [ 7 ],
					],
					'credentials.revoke'      => [ 'times' => 0 ],
					'store.track_existing'    => [ 'times' => 0 ],
					'store.drop_starting'     => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [
			'success' => false,
			'code'    => ClientResult::SITE_BUSY,
			'message' => 'Another license.',
		],
	],
	'testABackedOffIssuerShouldSayWhenToTryAgain'                         => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale'     => [ 'return' => [] ],
					'store.active'            => [ 'return' => null ],
					'selector.select'         => [ 'return' => $targets ],
					'store.save_starting'     => [ 'times' => 1 ],
					'token.for_start'         => [
						'return' => [
							'wp_error' => [
								'code'    => 'auto_config_issuer_backoff',
								'message' => 'Backed off.',
								'data'    => [
									'retry_after'    => 42,
									'kind'           => 'outage',
									'cause' => 'auto_config_issuer_unreachable',
								],
							],
						],
					],
					'credentials.revoke_user' => [ 'times' => 1 ],
					'store.drop_starting'     => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [
			'code'             => 'auto_config_issuer_backoff',
			'message_contains' => 'could not be reached a moment ago. Try again in 42 seconds',
		],
	],
	'testANotEntitledLicenseShouldGetItsOwnMessage'                       => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale'     => [ 'return' => [] ],
					'store.active'            => [ 'return' => null ],
					'selector.select'         => [ 'return' => $targets ],
					'store.save_starting'     => [ 'times' => 1 ],
					'token.for_start'         => [ 'return' => [ 'wp_error' => [ 'code' => 'auto_config_not_entitled' ] ] ],
					'credentials.revoke_user' => [ 'times' => 1 ],
					'store.drop_starting'     => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [ 'message_contains' => 'include AI features' ],
	],
	'testABackOffAfterARefusedLicenseShouldSayItWasRefused'                => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale'     => [ 'return' => [] ],
					'store.active'            => [ 'return' => null ],
					'selector.select'         => [ 'return' => $targets ],
					'store.save_starting'     => [ 'times' => 1 ],
					'token.for_start'         => [
						'return' => [
							'wp_error' => [
								'code'    => 'auto_config_issuer_backoff',
								'message' => 'Backed off.',
								'data'    => [
									'retry_after'    => 17,
									'kind'           => 'flat',
									'cause' => 'auto_config_not_entitled',
								],
							],
						],
					],
					'credentials.revoke_user' => [ 'times' => 1 ],
					'store.drop_starting'     => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [ 'message_contains' => 'refused access a moment ago: the license must be active and include AI features. Try again in 17 seconds' ],
	],
	'testABackOffAfterAnotherRefusalShouldNotSayUnreachable'              => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale'     => [ 'return' => [] ],
					'store.active'            => [ 'return' => null ],
					'selector.select'         => [ 'return' => $targets ],
					'store.save_starting'     => [ 'times' => 1 ],
					'token.for_start'         => [
						'return' => [
							'wp_error' => [
								'code'    => 'auto_config_issuer_backoff',
								'message' => 'Backed off.',
								'data'    => [
									'retry_after'    => 1,
									'kind'           => 'flat',
									'cause' => 'auto_config_issuer_failed',
								],
							],
						],
					],
					'credentials.revoke_user' => [ 'times' => 1 ],
					'store.drop_starting'     => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [ 'message_contains' => 'refused the request a moment ago. Try again in 1 second.' ],
	],
	'testTheContextShouldBeBuiltBeforeAnythingIsSavedOrMinted'            => [
		'config'   => [
			'context_throws' => true,
			'mocks'          => array_merge(
				$lock,
				[
					'store.abandon_stale' => [
						'times'  => 1,
						'return' => [],
					],
					'store.active'        => [ 'returns' => [ null ] ],
					'store.save_starting' => [ 'times' => 0 ],
					'token.for_start'     => [ 'times' => 0 ],
					'client.start'        => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [ 'exception' => \RuntimeException::class ],
	],
	'testStartShouldSendTheContextOfTheUser'                              => [
		'config'   => [
			'context' => $context,
			'mocks'   => array_merge(
				$until_the_call(),
				[
					'client.start'        => [
						'times'  => 1,
						'record' => true,
						'return' => $ok( $job_id ),
					],
					'store.set_running'   => [ 'return' => true ],
					'store.get'           => [ 'return' => $job ],
					'credentials.revoke'  => [ 'times' => 0 ],
					'store.drop_starting' => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'        => true,
			'start_contexts' => [ $context ],
		],
	],
	'testAContextRefusedByTheServiceShouldBeSentAgainOnceWithoutItAndKeepTheJob' => [
		'config'   => [
			'context' => $context,
			'mocks'   => array_merge(
				$until_the_call(),
				[
					'client.start'        => [
						'times'   => 2,
						'record'  => true,
						'returns' => [ $refused( [ 'context.plugins.3.name', 'targets' ] ), $ok( $job_id ) ],
					],
					'store.set_running'   => [
						'times'  => 1,
						'with'   => [ $job_id ],
						'return' => true,
					],
					'store.get'           => [ 'return' => $job ],
					'token.for_start'     => [
						'times'  => 1,
						'return' => 'the password',
					],
					'credentials.revoke'  => [ 'times' => 0 ],
					'store.drop_starting' => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'        => true,
			'code'           => 'started',
			'start_contexts' => [ $context, [] ],
		],
	],
	'testAContextFieldNamedAloneShouldAlsoBeSentAgainWithoutTheContext' => [
		'config'   => [
			'context' => $context,
			'mocks'   => array_merge(
				$until_the_call(),
				[
					'client.start'        => [
						'times'   => 2,
						'record'  => true,
						'returns' => [ $refused( [ 'context' ] ), $ok( $job_id ) ],
					],
					'store.set_running'   => [ 'return' => true ],
					'store.get'           => [ 'return' => $job ],
					'credentials.revoke'  => [ 'times' => 0 ],
					'store.drop_starting' => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'        => true,
			'start_contexts' => [ $context, [] ],
		],
	],
	'testAContextRefusedTwiceShouldNotBeSentAThirdTimeAndShouldFail' => [
		'config'   => [
			'context' => $context,
			'mocks'   => array_merge(
				$until_the_call(),
				[
					'client.start'        => [
						'times'   => 2,
						'record'  => true,
						'returns' => [ $refused( [ 'context.hosting' ] ), $refused( [ 'context.hosting' ] ) ],
					],
					'credentials.revoke_user' => [
						'times' => 1,
						'with'  => [ 7 ],
					],
					'store.drop_starting' => [ 'times' => 1 ],
					'store.set_running'   => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'        => false,
			'code'           => ClientResult::INVALID,
			'start_contexts' => [ $context, [] ],
		],
	],
	'testA400AboutAnotherFieldShouldNotBeSentAgainAndShouldFail'          => [
		'config'   => [
			'context' => $context,
			'mocks'   => array_merge(
				$until_the_call(),
				[
					'client.start'        => [
						'times'   => 1,
						'record'  => true,
						'returns' => [ $refused( [ 'targets.0.url', 'options' ] ) ],
					],
					'credentials.revoke_user' => [
						'times' => 1,
						'with'  => [ 7 ],
					],
					'store.drop_starting' => [ 'times' => 1 ],
					'store.set_running'   => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'        => false,
			'code'           => ClientResult::INVALID,
			'start_contexts' => [ $context ],
		],
	],
	'testA400WithoutAnyFieldShouldNotBeSentAgain'                         => [
		'config'   => [
			'context' => $context,
			'mocks'   => array_merge(
				$until_the_call(),
				[
					'client.start'        => [
						'times'   => 1,
						'record'  => true,
						'returns' => [ $refused( [] ) ],
					],
					'credentials.revoke_user' => [
						'times' => 1,
						'with'  => [ 7 ],
					],
					'store.drop_starting' => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [
			'success'        => false,
			'start_contexts' => [ $context ],
		],
	],
	'testAnotherFailureShouldNotBeSentAgainWithoutTheContext'             => [
		'config'   => [
			'context' => $context,
			'mocks'   => array_merge(
				$until_the_call(),
				[
					'client.start'        => [
						'times'   => 1,
						'record'  => true,
						'returns' => [
							[
								'result' => ClientResult::ERROR,
								'fields' => [
									'http_status' => 500,
									'message'     => 'boom',
									'data'        => [ 'error_fields' => [ 'context' ] ],
								],
							],
						],
					],
					// A 500 leaves it unknown whether the job was created: the start and its password are kept.
					'credentials.revoke_user' => [ 'times' => 0 ],
					'store.drop_starting'     => [ 'times' => 0 ],
					'restorer.discard'        => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'        => false,
			'start_contexts' => [ $context ],
		],
	],
	'testAnEmptyContextRefusedWithAContextFieldShouldNotBeSentAgain'      => [
		'config'   => [
			'context' => [],
			'mocks'   => array_merge(
				$until_the_call(),
				[
					'client.start'        => [
						'times'   => 1,
						'record'  => true,
						'returns' => [ $refused( [ 'context.hosting' ] ) ],
					],
					'credentials.revoke_user' => [
						'times' => 1,
						'with'  => [ 7 ],
					],
					'store.drop_starting' => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [
			'success'        => false,
			'start_contexts' => [ [] ],
		],
	],
];
