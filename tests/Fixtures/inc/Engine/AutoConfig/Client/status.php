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
				'enabled'          => 2,
				'disabled'         => 1,
				'failure_reason'   => 'finalize_failed',
			],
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
