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

$lock = [
	'store.lock'   => [
		'times'  => 1,
		'return' => true,
	],
	'store.unlock' => [ 'times' => 1 ],
];

// A start going up to the call of the service, the job the start saved being the active one afterwards.
$until_the_call = function ( $active_after = null ) use ( $lock, $service ) {
	return array_merge(
		$lock,
		[
			'store.abandon_stale' => [
				'times'  => 1,
				'return' => [],
			],
			'store.active'        => [ 'returns' => [ null, $active_after ] ],
			'store.save_starting' => [
				'times' => 1,
				'with'  => [ 7, $service ],
			],
			'credentials.mint'    => [
				'times'  => 1,
				'with'   => [ 7 ],
				'return' => 'the password',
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
					'credentials.revoke'  => [ 'times' => 1 ],
					'store.drop_starting' => [ 'times' => 1 ],
					'store.set_running'   => [ 'times' => 0 ],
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
					'credentials.revoke'    => [ 'times' => 1 ],
					'store.track_existing'  => [
						'times'  => 1,
						'with'   => [ $id ],
						'return' => false,
					],
					'store.drop_starting'   => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [
			'code' => ClientResult::CONFLICT,
			'job'  => null,
		],
	];
};

$refused_before_the_lock = [
	'store.lock'         => [ 'times' => 0 ],
	'credentials.mint'   => [ 'times' => 0 ],
];

return [
	'testStartShouldBeRefusedWithTheReasonAndTouchNothingWhenUnavailable' => [
		'config'   => [
			'mocks' => [
				'config.is_available'  => [ 'return' => false ],
				'config.missing'       => [ 'return' => [ 'The constant X is not defined.' ] ],
				'store.lock'           => [ 'times' => 0 ],
				'store.save_starting'  => [ 'times' => 0 ],
				'credentials.mint'     => [ 'times' => 0 ],
				'client.start'         => [ 'times' => 0 ],
			],
		],
		'expected' => [
			'success' => false,
			'code'    => 'unavailable',
			'message' => 'The constant X is not defined.',
		],
	],
	'testStartShouldGiveTheUnavailableReasonWhenNothingIsMissing'         => [
		'config'   => [
			'mocks' => [
				'config.is_available'         => [ 'return' => false ],
				'config.missing'              => [ 'return' => [] ],
				'config.unavailable_reason'   => [ 'return' => 'Needs HTTPS.' ],
				'store.lock'                  => [ 'times' => 0 ],
			],
		],
		'expected' => [ 'message' => 'Needs HTTPS.' ],
	],
	'testStartShouldRefuseBadPagesOrOptionsBeforeTheLock with too many pages' => [
		'config'   => [
			'pages_text' => "/a/\n/b/\n/c/\n/d/",
			'mocks'      => $refused_before_the_lock,
		],
		'expected' => [ 'code' => 'invalid_pages' ],
	],
	'testStartShouldRefuseBadPagesOrOptionsBeforeTheLock with another host' => [
		'config'   => [
			'pages_text' => 'https://other.com/a/',
			'mocks'      => $refused_before_the_lock,
		],
		'expected' => [ 'code' => 'invalid_pages' ],
	],
	'testStartShouldRefuseBadPagesOrOptionsBeforeTheLock with a long option name' => [
		'config'   => [
			'options_text' => str_repeat( 'a', 101 ),
			'mocks'        => $refused_before_the_lock,
		],
		'expected' => [ 'code' => 'invalid_options' ],
	],
	'testABusyLockShouldSaveNothingAndSayToTryAgain'                      => [
		'config'   => [
			'mocks' => [
				'store.lock'          => [
					'times'  => 1,
					'return' => false,
				],
				'store.unlock'        => [ 'times' => 0 ],
				'store.save_starting' => [ 'times' => 0 ],
				'credentials.mint'    => [ 'times' => 0 ],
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
					'store.active'        => [
						'times'  => 1,
						'return' => $job,
					],
					'store.save_starting' => [ 'times' => 0 ],
					'credentials.mint'    => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'code' => 'active',
			'job'  => $job,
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
					'store.active'        => [ 'returns' => [ null, $starting ] ],
					'store.save_starting' => [ 'times' => 1 ],
					'credentials.mint'    => [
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
						'with'   => [ $service, $job_id ],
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
				'credentials.mint'    => [ 'times' => 0 ],
				'client.start'        => [ 'times' => 0 ],
			],
		],
		'expected' => [
			'code'             => 'busy',
			'message_contains' => 'try again',
		],
	],
	'testStartShouldSendTheParsedPagesAndOptionsAndKeepTheJob'            => [
		'config'   => [
			'options_text' => "minify_css,\nDelay_JS",
			'pages_text'   => '/about/',
			'mocks'        => array_merge(
				$until_the_call(),
				[
					'client.start'        => [
						'times'  => 1,
						'with'   => [ 'admin', 'the password', [ 'https://site.example.com/about/' ], [ 'minify_css', 'Delay_JS' ], [] ],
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
				]
			),
		],
		'expected' => [
			'success' => true,
			'code'    => 'started',
			'job.id'  => $job_id,
		],
	],
	'testAnEmptyOptionsAndPagesFieldShouldSendNothingExtra'               => [
		'config'   => [
			'mocks' => array_merge(
				$until_the_call(),
				[
					'client.start'      => [
						'times'  => 1,
						'with'   => [ 'admin', 'the password', [], [], [] ],
						'return' => $ok( $job_id ),
					],
					'store.set_running' => [ 'return' => true ],
					'store.get'         => [ 'return' => $job ],
				]
			),
		],
		'expected' => [ 'success' => true ],
	],
	'testAMintErrorShouldDropTheJobAndRevoke'                             => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale' => [ 'return' => [] ],
					'store.active'        => [ 'return' => null ],
					'store.save_starting' => [ 'times' => 1 ],
					'credentials.mint'    => [
						'times'  => 1,
						'return' => [
							'wp_error' => [
								'code'    => 'some_error',
								'message' => 'It failed.',
							],
						],
					],
					'credentials.revoke'  => [ 'times' => 1 ],
					'store.drop_starting' => [ 'times' => 1 ],
					'client.start'        => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'code'    => 'some_error',
			'message' => 'It failed.',
		],
	],
	'testAMissingConsentShouldAskToTickTheBox'                            => [
		'config'   => [
			'mocks' => array_merge(
				$lock,
				[
					'store.abandon_stale' => [ 'return' => [] ],
					'store.active'        => [ 'return' => null ],
					'store.save_starting' => [ 'times' => 1 ],
					'credentials.mint'    => [ 'return' => [ 'wp_error' => [ 'code' => 'wap_client_consent_required' ] ] ],
					'credentials.revoke'  => [ 'times' => 1 ],
					'store.drop_starting' => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [ 'message_contains' => 'consent box' ],
	],
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with 400 invalid'      => $failed( ClientResult::INVALID, [ 'http_status' => 400, 'message' => 'Refused.', 'options' => [ 'minify_css' ] ], [ 'minify_css' ] ),
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with 401 unauthorized' => $failed( ClientResult::UNAUTHORIZED, [ 'http_status' => 401, 'message' => 'Secret.' ] ),
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with 429 busy'         => $failed( ClientResult::BUSY, [ 'http_status' => 429, 'message' => 'Busy.', 'retry_after' => 30 ], [], 30 ),
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with 503 busy'         => $failed( ClientResult::BUSY, [ 'http_status' => 503, 'message' => 'Down.', 'retry_after' => 60 ], [], 60 ),
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with network error'    => $failed( ClientResult::ERROR, [ 'message' => 'No route.' ] ),
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with refused'          => $failed( ClientResult::REFUSED, [ 'message' => 'No license.' ] ),
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with too large'        => $failed( ClientResult::TOO_LARGE, [ 'http_status' => 201, 'message' => 'Large.' ] ),
	'testAFailedStartShouldRevokeTheNewPasswordAndDropTheJob with invalid response' => $failed( ClientResult::INVALID_RESPONSE, [ 'http_status' => 201, 'message' => 'Unreadable.' ] ),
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
					'credentials.revoke'   => [ 'times' => 1 ],
					'store.track_existing' => [
						'times'  => 1,
						'with'   => [ $other ],
						'return' => true,
					],
					'store.drop_starting'  => [ 'times' => 0 ],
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
					'credentials.mint'    => [ 'times' => 0 ],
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
					'credentials.mint'    => [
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
					'credentials.revoke'  => [ 'times' => 1 ],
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
					'credentials.revoke'  => [ 'times' => 1 ],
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
					'credentials.revoke'  => [ 'times' => 1 ],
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
					'credentials.revoke'  => [ 'times' => 1 ],
					'store.drop_starting' => [ 'times' => 1 ],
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
					'credentials.revoke'  => [ 'times' => 1 ],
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
