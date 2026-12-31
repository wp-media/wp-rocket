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

$get = [
	'with'   => [ $job_id ],
	'return' => $job,
];

return [
	'testACancelShouldKeepThePasswordAndMarkTheJob'                      => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => array_merge(
				$lock,
				[
					'store.get'                   => $get,
					'client.cancel'               => [
						'times'  => 1,
						'with'   => [ $service, $job_id, 'read-token' ],
						'return' => [
							'result' => ClientResult::OK,
							'fields' => [ 'http_status' => 202 ],
						],
					],
					'store.mark_cancel_requested' => [
						'times'  => 1,
						'with'   => [ $job_id ],
						'return' => true,
					],
					'store.mark_cancel_failed'    => [ 'times' => 0 ],
					'credentials.revoke'          => [ 'times' => 0 ],
					// The service restores the site while it cancels: nothing is put back until the job ends.
					'restorer.settle'             => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success' => true,
			'code'    => 'cancel_requested',
		],
	],
	'testAFailedCancelShouldStayAvailableAndNeverRevoke'                 => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => array_merge(
				$lock,
				[
					'store.get'                   => $get,
					'client.cancel'               => [
						'return' => [
							'result' => ClientResult::ERROR,
							'fields' => [ 'message' => 'No route.' ],
						],
					],
					'store.mark_cancel_failed'    => [
						'times' => 1,
						'with'  => [ $job_id ],
					],
					'store.mark_cancel_requested' => [ 'times' => 0 ],
					'credentials.revoke'          => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success' => false,
			'message' => 'No route.',
		],
	],
	'testACancelAfterTheTestEndedShouldRefreshTheStatusInstead'          => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => array_merge(
				$lock,
				[
					'store.get'                => [ 'return' => $job ],
					'client.cancel'            => [
						'times'  => 1,
						'return' => [
							'result' => ClientResult::FINISHED,
							'fields' => [ 'http_status' => 409 ],
						],
					],
					'client.status'            => [
						'times'  => 1,
						'return' => [
							'result' => ClientResult::OK,
							'fields' => [ 'data' => [ 'state' => 'succeeded' ] ],
						],
					],
					'store.apply_status'       => [
						'times'  => 1,
						'return' => true,
					],
					'store.abandon_stale'      => [ 'return' => [] ],
					'store.mark_cancel_failed' => [ 'times' => 0 ],
					'credentials.revoke'       => [ 'times' => 1 ],
				]
			),
		],
		'expected' => [ 'code' => 'status' ],
	],
	'testACancelThatArrivesAfterTheJobEndedShouldNotPromiseThePasswordStays' => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => array_merge(
				$lock,
				[
					'store.get'                   => [
						'with'    => [ $job_id ],
						'returns' => [ $job, array_merge( $job, [ 'state' => JobStore::ABANDONED ] ) ],
					],
					'client.cancel'               => [
						'return' => [
							'result' => ClientResult::OK,
							'fields' => [ 'http_status' => 202 ],
						],
					],
					'store.mark_cancel_requested' => [
						'times'  => 1,
						'return' => false,
					],
					'credentials.revoke'          => [ 'times' => 0 ],
				]
			),
		],
		'expected' => [
			'success'   => false,
			'code'      => 'cancel_late',
			'job.state' => JobStore::ABANDONED,
		],
	],
	'testABusyLockShouldNotSaveTheCancelAndShouldSayToRefresh'           => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => [
				'store.get'                   => [ 'return' => $job ],
				'client.cancel'               => [
					'return' => [
						'result' => ClientResult::OK,
						'fields' => [ 'http_status' => 202 ],
					],
				],
				'store.lock'                  => [
					'times'  => 1,
					'return' => false,
				],
				'store.mark_cancel_requested' => [ 'times' => 0 ],
				'store.mark_cancel_failed'    => [ 'times' => 0 ],
				'credentials.revoke'          => [ 'times' => 0 ],
			],
		],
		'expected' => [
			'code'             => 'busy',
			'message_contains' => 'accepted the cancel',
		],
	],
	'testAJobThatCannotBeCancelledShouldNotCallTheService with starting' => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => [
				'store.get'     => [ 'return' => array_merge( $job, [ 'state' => JobStore::STARTING, 'id' => '' ] ) ],
				'store.lock'    => [ 'times' => 0 ],
				'client.cancel' => [ 'times' => 0 ],
			],
		],
		'expected' => [ 'code' => 'not_started' ],
	],
	'testAJobThatCannotBeCancelledShouldNotCallTheService with final'    => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => [
				'store.get'     => [ 'return' => array_merge( $job, [ 'state' => JobStore::FINAL ] ) ],
				'store.lock'    => [ 'times' => 0 ],
				'client.cancel' => [ 'times' => 0 ],
			],
		],
		'expected' => [ 'code' => 'not_running' ],
	],
	'testAJobThatCannotBeCancelledShouldNotCallTheService with abandoned' => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => [
				'store.get'     => [ 'return' => array_merge( $job, [ 'state' => JobStore::ABANDONED ] ) ],
				'store.lock'    => [ 'times' => 0 ],
				'client.cancel' => [ 'times' => 0 ],
			],
		],
		'expected' => [ 'code' => 'not_running' ],
	],
	'testAJobThatCannotBeCancelledShouldNotCallTheService with cancel requested' => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => [
				'store.get'     => [ 'return' => array_merge( $job, [ 'state' => JobStore::CANCEL_REQUESTED ] ) ],
				'store.lock'    => [ 'times' => 0 ],
				'client.cancel' => [ 'times' => 0 ],
			],
		],
		'expected' => [ 'code' => 'not_running' ],
	],
	'testCancelWithoutAJobShouldSayThereIsNone'                          => [
		'config'   => [
			'job_id' => '',
			'mocks'  => [ 'store.active' => [ 'return' => null ] ],
		],
		'expected' => [ 'code' => 'no_job' ],
	],
	'testWithoutConsentNothingIsSentAndTheJobIsNotMarked'                       => [
		'config'   => [
			'job_id' => $job_id,
			'mocks'  => [
				'store.lock'                 => [ 'times' => 0 ],
				'store.get'                  => [
					'with'   => [ $job_id ],
					'return' => $job,
				],
				'token.for_read'             => [
					'times'  => 1,
					'with'   => [ 7 ],
					'return' => [
						'wp_error' => [
							'code'    => 'auto_config_consent_required',
							'message' => 'Consent is required.',
						],
					],
				],
				'client.cancel'              => [ 'times' => 0 ],
				'store.mark_cancel_requested' => [ 'times' => 0 ],
				'store.mark_cancel_failed'   => [ 'times' => 0 ],
			],
		],
		'expected' => [
			'success'          => false,
			'code'             => ClientResult::REFUSED,
			'message_contains' => 'consent',
			'job.state'        => 'running',
		],
	],
];
