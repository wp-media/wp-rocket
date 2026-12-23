<?php

use WP_Rocket\Engine\AutoConfig\Client;
use WP_Rocket\Engine\AutoConfig\ClientResult;

$job_id      = 'CONFIG--01HZX0000000000000000000AA';
$key         = 'LICENSEKEY123456';
$status_body = [
	'jobId'           => $job_id,
	'state'           => 'running',
	'step'            => [
		'type'   => 'check',
		'status' => 'running',
	],
	'cancelRequested' => false,
	'error'           => null,
	'secret_field'    => 'must not be returned',
	'result'          => null,
];
// Builds a service steps list: each item is a type, or [ type, decision ] for a done `decide`.
$steps       = function ( array $items ): array {
	return array_map(
		function ( $item ) {
			return is_array( $item )
				? [
					'type'   => $item[0],
					'status' => 'done',
					'result' => [ 'decision' => $item[1] ],
				]
				: [
					'type'   => $item,
					'status' => 'done',
				];
		},
		$items
	);
};
$ok_answer   = [
	'code' => 200,
	'body' => $status_body,
];

return [
	'testStatusShouldSendTheCurrentLicenseEmailAndReturnOnlyParsedFields' => [
		'config'   => [
			'answer' => $ok_answer,
		],
		'expected' => [
			'ok'            => true,
			'request'       => [
				'method'  => 'GET',
				'url'     => 'https://service.example.com/jobs/' . $job_id,
				'headers' => [ 'x-license-email' => 'owner@example.com' ],
				'args'    => [ 'limit_response_size' => 8388608 ],
			],
			'data'          => [
				'state'            => 'running',
				'step'             => 'check',
				'ui_steps'         => [ 1 => 'running', 2 => 'pending', 3 => 'pending', 4 => 'pending' ],
				'settings'         => [],
				'error'            => '',
				'cancel_requested' => false,
				'summary'          => null,
			],
			'data_excludes' => [ 'must not be returned' ],
		],
	],
	'testStatusShouldSummariseAFinishedJob' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => array_merge(
					$status_body,
					[
						'state'  => 'failed',
						'error'  => 'finalize_failed',
						'result' => [
							'outcome'  => 'failed',
							'failure'  => [
								'reason'  => 'finalize_failed',
								'message' => 'long text',
							],
							'enabled'  => [ [ 'option' => 'a' ], [ 'option' => 'b' ] ],
							'disabled' => [ [ 'options' => [ 'c' ] ] ],
							'restore'  => [ 'verified' => true ],
						],
					]
				),
			],
		],
		'expected' => [
			'summary' => [
				'outcome'          => 'failed',
				'restore_verified' => true,
				'restore_full'     => false,
				'enabled'          => 2,
				'disabled'         => 1,
				'failure_reason'   => 'finalize_failed',
			],
		],
	],
	'testStatusShouldReadAFullVerifiedRestore' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => array_merge(
					$status_body,
					[
						'state'  => 'succeeded',
						'result' => [
							'outcome' => 'succeeded',
							'enabled' => [ [ 'option' => 'lazyload', 'status' => 'enabled' ] ],
							'restore' => [
								'verified' => true,
								'mode'     => 'full',
							],
						],
					]
				),
			],
		],
		'expected' => [
			'summary' => [
				'outcome'          => 'succeeded',
				'restore_verified' => true,
				'restore_full'     => true,
				'enabled'          => 1,
				'disabled'         => 0,
				'failure_reason'   => '',
			],
		],
	],
	'testStatusShouldNotReadAnotherModeAsFull' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => array_merge(
					$status_body,
					[
						'state'  => 'succeeded',
						'result' => [
							'outcome' => 'succeeded',
							'restore' => [
								'verified' => true,
								'mode'     => 'partial',
							],
						],
					]
				),
			],
		],
		'expected' => [
			'summary' => [
				'outcome'          => 'succeeded',
				'restore_verified' => true,
				'restore_full'     => false,
				'enabled'          => 0,
				'disabled'         => 0,
				'failure_reason'   => '',
			],
		],
	],
	'testStatusShouldReadATimedOutJobWhoseRestoreFailedAsNotVerified' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => array_merge(
					$status_body,
					[
						'state'  => 'failed',
						'error'  => 'job_timeout',
						'result' => [
							'outcome' => 'failed',
							'failure' => [ 'reason' => 'job_timeout' ],
							'restore' => [ 'verified' => false ],
						],
					]
				),
			],
		],
		'expected' => [
			'summary' => [
				'outcome'          => 'failed',
				'restore_verified' => false,
				'restore_full'     => false,
				'enabled'          => 0,
				'disabled'         => 0,
				'failure_reason'   => 'job_timeout',
			],
		],
	],
	'testStatusShouldReadOnlyTheBooleanTrueAsVerified' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => array_merge(
					$status_body,
					[
						'state'  => 'succeeded',
						'result' => [
							'outcome' => 'succeeded',
							'restore' => [
								'verified' => 'true',
								'mode'     => 'full',
							],
						],
					]
				),
			],
		],
		'expected' => [
			'summary' => [
				'outcome'          => 'succeeded',
				'restore_verified' => false,
				'restore_full'     => true,
				'enabled'          => 0,
				'disabled'         => 0,
				'failure_reason'   => '',
			],
		],
	],
	'testStatusShouldKeepTheStepsAndSettingsOfTheAllGoodOutcome' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => array_merge(
					$status_body,
					[
						'state'  => 'succeeded',
						'steps'  => $steps( [ 'preflight', 'snapshot', 'baseline', 'stability', 'plan', 'apply', 'check', [ 'decide', 'clean' ], 'finalize' ] ),
						'result' => [
							'outcome'        => 'succeeded',
							'enabled'        => [
								[
									'option' => 'minify_css',
									'tier'   => '2-minification',
									'status' => 'enabled',
								],
								[
									'option' => 'lazyload',
									'tier'   => '3-media',
									'status' => 'enabled_unverified',
								],
							],
							'disabled'       => [],
							'couldNotVerify' => [],
							'restore'        => [ 'verified' => true ],
						],
					]
				),
			],
		],
		'expected' => [
			'ui_steps' => [ 1 => 'done', 2 => 'done', 3 => 'skipped', 4 => 'done' ],
			'settings' => [
				[
					'option' => 'minify_css',
					'status' => 'enabled',
				],
				[
					'option' => 'lazyload',
					'status' => 'enabled_unverified',
				],
			],
		],
	],
	'testStatusShouldKeepTheStepsAndSettingsOfTheBisectionOutcome' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => array_merge(
					$status_body,
					[
						'state'  => 'succeeded',
						'steps'  => $steps( [ 'preflight', 'snapshot', 'baseline', 'stability', 'plan', 'apply', 'check', [ 'decide', 'split' ], 'apply', 'check', [ 'decide', 'halfA_clean' ], 'apply', 'wait_cron', 'check', [ 'decide', 'clean' ], 'finalize' ] ),
						'result' => [
							'outcome'        => 'succeeded',
							'enabled'        => [
								[
									'option' => 'minify_js',
									'status' => 'enabled',
								],
							],
							'disabled'       => [],
							'couldNotVerify' => [
								[
									'options'     => [ 'remove_unused_css' ],
									'batchTierId' => '5-rucss',
									'reason'      => 'marker_not_found',
								],
							],
							'restore'        => [ 'verified' => true ],
						],
					]
				),
			],
		],
		'expected' => [
			'ui_steps' => [ 1 => 'done', 2 => 'done', 3 => 'done', 4 => 'done' ],
			'settings' => [
				[
					'option' => 'minify_js',
					'status' => 'enabled',
				],
				[
					'option' => 'remove_unused_css',
					'status' => 'could_not_verify',
				],
			],
		],
	],
	'testStatusShouldKeepTheStepsAndSettingsOfTheOneSettingFailsOutcome' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => array_merge(
					$status_body,
					[
						'state'  => 'succeeded',
						'steps'  => $steps( [ 'preflight', 'snapshot', 'baseline', 'stability', 'plan', 'apply', 'check', [ 'decide', 'disable' ], 'finalize' ] ),
						'result' => [
							'outcome'        => 'succeeded',
							'enabled'        => [
								[
									'option' => 'minify_css',
									'status' => 'enabled',
								],
							],
							'disabled'       => [
								[
									'options'  => [ 'delay_js' ],
									'tier'     => '6-delay-js',
									'reason'   => 'regression',
									'evidence' => [ 'big' => 'evidence must not be kept' ],
								],
							],
							'couldNotVerify' => [],
							'restore'        => [ 'verified' => true ],
						],
					]
				),
			],
		],
		'expected' => [
			'ui_steps'      => [ 1 => 'done', 2 => 'done', 3 => 'done', 4 => 'done' ],
			'settings'      => [
				[
					'option' => 'minify_css',
					'status' => 'enabled',
				],
				[
					'option' => 'delay_js',
					'status' => 'disabled',
				],
			],
			'data_excludes' => [ 'evidence must not be kept' ],
		],
	],
	'testStatusShouldDropSettingsThatAreNotKeySafeUnknownOrRepeated' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => array_merge(
					$status_body,
					[
						'state'  => 'succeeded',
						'result' => [
							'enabled'        => [
								[
									'option' => 'minify_css',
									'status' => 'enabled',
								],
								[
									'option' => 'Minify_CSS',
									'status' => 'enabled',
								],
								[
									'option' => '<script>x</script>',
									'status' => 'enabled',
								],
								[
									'option' => 'lazyload',
									'status' => 'kept',
								],
								[ 'option' => 'emoji' ],
								[
									'option' => [ 'nested' ],
									'status' => 'enabled',
								],
								'not a row',
							],
							'disabled'       => [
								[ 'options' => [ 'minify_css', 'delay_js', 42 ] ],
								[ 'options' => 'cdn' ],
								[ 'no_options' => true ],
							],
							'couldNotVerify' => 'not a list',
						],
					]
				),
			],
		],
		'expected' => [
			'settings' => [
				[
					'option' => 'minify_css',
					'status' => 'enabled',
				],
				[
					'option' => 'delay_js',
					'status' => 'disabled',
				],
			],
		],
	],
	'testStatusShouldKeepAtMostOneHundredSettings' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => array_merge(
					$status_body,
					[
						'state'  => 'succeeded',
						'result' => [
							'enabled' => array_map(
								function ( $index ) {
									return [
										'option' => 'option_' . $index,
										'status' => 'enabled',
									];
								},
								range( 1, 150 )
							),
						],
					]
				),
			],
		],
		'expected' => [
			'settings_count' => 100,
		],
	],
	'testErrorAndFailureReasonShouldBeCleanedBeforeBeingKept' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => array_merge(
					$status_body,
					[
						'error'  => '<b>boom</b> ' . $key,
						'result' => [ 'failure' => [ 'reason' => '<script>x</script>bad ' . $key ] ],
					]
				),
			],
		],
		'expected' => [
			'data_clean' => [
				'error'                 => [ '<', $key ],
				'summary.failure_reason' => [ '<', $key ],
			],
		],
	],
	'testShouldNotSplitAMultibyteCharacterWhenCuttingStoredText' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => array_merge( $status_body, [ 'error' => str_repeat( 'é', 80 ) ] ),
			],
		],
		'expected' => [
			'json_safe' => [ 'error' ],
			'max_bytes' => [ 'error' => 100 ],
		],
	],
	'testStatusShouldRefuseABodyAtTheLimit' => [
		'config'   => [
			'answer' => [
				'code'   => 200,
				'body'   => $status_body,
				'pad_to' => Client::STATUS_LIMIT,
			],
		],
		'expected' => [
			'kind'       => ClientResult::TOO_LARGE,
			'unreadable' => true,
			'data'       => [],
		],
	],
	'testStatusShouldReadABodyBelowTheLimit' => [
		'config'   => [
			'answer' => [
				'code'   => 200,
				'body'   => $status_body,
				'pad_to' => Client::STATUS_LIMIT - 1,
			],
		],
		'expected' => [
			'ok' => true,
		],
	],
	'testStatusShouldTreatABodyThatIsNotJsonAsUnreadable' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => 'not json',
			],
		],
		'expected' => [
			'kind'       => ClientResult::INVALID_RESPONSE,
			'unreadable' => true,
		],
	],
	'testStatusShouldTreatAMissingJobAsUnreadable' => [
		'config'   => [
			'answer' => [ 'code' => 404 ],
		],
		'expected' => [
			'unreadable' => true,
		],
	],
	'testStatusShouldTreatAMissingOwnerAsUnreadable' => [
		'config'   => [
			'answer' => [
				'code' => 400,
				'body' => [ 'error' => 'missing_owner' ],
			],
		],
		'expected' => [
			'unreadable' => true,
		],
	],
	'testStatusShouldNotTreatAServerErrorAsUnreadable' => [
		'config'   => [
			'answer' => [ 'code' => 500 ],
		],
		'expected' => [
			'unreadable' => false,
		],
	],
	'testShouldRefuseBeforeAnyRequestWhenNoAddressIsConfigured' => [
		'config'   => [
			'service_url' => null,
			'answer'      => $ok_answer,
		],
		'expected' => [
			'kind'     => ClientResult::REFUSED,
			'no_calls' => true,
		],
	],
	'testShouldRefuseASavedAddressThatDoesNotMatchBeforeAnyRequest: other host' => [
		'config'   => [
			'saved_url' => 'https://evil.example.org',
			'answer'    => $ok_answer,
		],
		'expected' => [
			'kind'     => ClientResult::REFUSED,
			'no_calls' => true,
		],
	],
	'testShouldRefuseASavedAddressThatDoesNotMatchBeforeAnyRequest: other port' => [
		'config'   => [
			'saved_url' => 'https://service.example.com:8443',
			'answer'    => $ok_answer,
		],
		'expected' => [
			'kind'     => ClientResult::REFUSED,
			'no_calls' => true,
		],
	],
	'testShouldRefuseASavedAddressThatDoesNotMatchBeforeAnyRequest: http' => [
		'config'   => [
			'saved_url' => 'http://service.example.com',
			'answer'    => $ok_answer,
		],
		'expected' => [
			'kind'     => ClientResult::REFUSED,
			'no_calls' => true,
		],
	],
	'testShouldRefuseASavedAddressThatDoesNotMatchBeforeAnyRequest: credentials' => [
		'config'   => [
			'saved_url' => 'https://user:pass@service.example.com',
			'answer'    => $ok_answer,
		],
		'expected' => [
			'kind'     => ClientResult::REFUSED,
			'no_calls' => true,
		],
	],
	'testShouldRefuseASavedAddressThatDoesNotMatchBeforeAnyRequest: empty' => [
		'config'   => [
			'saved_url' => '',
			'answer'    => $ok_answer,
		],
		'expected' => [
			'kind'     => ClientResult::REFUSED,
			'no_calls' => true,
		],
	],
	'testShouldAcceptTheSameHostWithAnyCaseAndAPath' => [
		'config'   => [
			'saved_url' => 'https://SERVICE.example.com/prefix/',
			'answer'    => $ok_answer,
		],
		'expected' => [
			'ok'      => true,
			'request' => [ 'url' => 'https://service.example.com/jobs/' . $job_id ],
		],
	],
	'testShouldBuildTheUrlFromTheConfiguredAddressWithItsPath' => [
		'config'   => [
			'service_url' => 'https://service.example.com/api/?x=1#frag',
			'saved_url'   => 'https://service.example.com/other',
			'answer'      => $ok_answer,
		],
		'expected' => [
			'ok'      => true,
			'request' => [ 'url' => 'https://service.example.com/api/jobs/' . $job_id ],
		],
	],
	'testShouldRefuseWithAnEmptyLicenseEmail' => [
		'config'   => [
			'email' => '',
		],
		'expected' => [
			'kind'     => ClientResult::REFUSED,
			'no_calls' => true,
		],
	],
	'testShouldRefuseWithAnEmptyJobId' => [
		'config'   => [
			'job_id' => '',
		],
		'expected' => [
			'kind'     => ClientResult::REFUSED,
			'no_calls' => true,
		],
	],
	'testShouldEncodeTheJobIdInThePath' => [
		'config'   => [
			'job_id' => '../x?y=1',
			'answer' => $ok_answer,
		],
		'expected' => [
			'request' => [ 'url' => 'https://service.example.com/jobs/..%2Fx%3Fy%3D1' ],
		],
	],
	'testShouldAddTheHostAndPortFiltersOnlyAroundTheCall' => [
		'config'   => [
			'answer' => $ok_answer,
		],
		'expected' => [
			'filters_only_around_call' => true,
		],
	],
];
