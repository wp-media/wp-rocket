<?php

use WP_Rocket\Engine\AutoConfig\ClientResult;

$job_id   = 'CONFIG--01HZX0000000000000000000AA';
$token = 'header.payload.signature-TOKEN';
$leak  = 'Bad ' . $token . ' <b>here</b>';

return [
	'testStartShouldSendTheBodyWithoutOptions' => [
		'config'   => [
			'answer'  => [
				'code' => 201,
				'body' => [ 'jobId' => $job_id ],
			],
			'targets' => [
				[
					'id'  => 'home',
					'url' => 'https://site.example.com/',
				],
				[
					'id'  => 'post',
					'url' => 'https://site.example.com/hello/',
				],
			],
		],
		'expected' => [
			'ok'      => true,
			'job_id'  => $job_id,
			'request' => [
				'method'       => 'POST',
				'url'          => 'https://service.example.com/jobs',
				'body'         => [
					'siteUrl'    => 'https://site.example.com',
					'wpUsername' => 'admin',
					'targets'    => [
						[
							'id'  => 'home',
							'url' => 'https://site.example.com/',
						],
						[
							'id'  => 'post',
							'url' => 'https://site.example.com/hello/',
						],
					],
				],
				'headers'      => [ 'Authorization' => 'Bearer ' . $token ],
				'body_missing' => [ 'options', 'applicationPassword', 'licenseEmail', 'licenseKey' ],
			],
		],
	],
	'testStartShouldFallBackToTheHomepageWithoutTargets' => [
		'config'   => [
			'answer' => [
				'code' => 201,
				'body' => [ 'jobId' => $job_id ],
			],
		],
		'expected' => [
			'ok'      => true,
			'request' => [
				'body' => [
					'targets' => [
						[
							'id'  => 'home',
							'url' => 'https://site.example.com/',
						],
					],
				],
			],
		],
	],
	'testStartShouldSendTheExactOptionsTyped' => [
		'config'   => [
			'answer'  => [
				'code' => 201,
				'body' => [ 'jobId' => $job_id ],
			],
			'options' => [ 'Delay_JS', 'minify_css' ],
		],
		'expected' => [
			'request' => [
				'body' => [ 'options' => [ 'Delay_JS', 'minify_css' ] ],
			],
		],
	],
	'testShouldNotFollowRedirectsAndSendNoServiceSecret' => [
		'config'   => [
			'answer' => [
				'code' => 201,
				'body' => [ 'jobId' => $job_id ],
			],
		],
		'expected' => [
			'request' => [
				'args'                 => [
					'redirection' => 0,
					'timeout'     => 30,
				],
				'header_names_exclude' => 'secret',
				'headers_missing'      => [ 'x-license-email', 'x-service-secret' ],
			],
		],
	],
	'400 gives the invalid message' => [
		'config'   => [
			'answer' => [
				'code' => 400,
				'body' => [
					'message' => 'bad',
					'options' => [ 'nope', 5 ],
				],
			],
		],
		'expected' => [
			'ok'          => false,
			'kind'        => ClientResult::INVALID,
			'http_status' => 400,
			'has_message' => true,
		],
	],
	'401 gives the unauthorized message' => [
		'config'   => [
			'answer' => [ 'code' => 401 ],
		],
		'expected' => [
			'ok'          => false,
			'kind'        => ClientResult::UNAUTHORIZED,
			'http_status' => 401,
			'has_message' => true,
		],
	],
	'404 gives the not found message' => [
		'config'   => [
			'answer' => [ 'code' => 404 ],
		],
		'expected' => [
			'ok'          => false,
			'kind'        => ClientResult::NOT_FOUND,
			'http_status' => 404,
			'has_message' => true,
		],
	],
	'409 gives the conflict message' => [
		'config'   => [
			'answer' => [
				'code' => 409,
				'body' => [ 'jobId' => $job_id ],
			],
		],
		'expected' => [
			'ok'          => false,
			'kind'        => ClientResult::CONFLICT,
			'http_status' => 409,
			'has_message' => true,
		],
	],
	'429 gives the busy message' => [
		'config'   => [
			'answer' => [
				'code'    => 429,
				'headers' => [ 'retry-after' => '120' ],
			],
		],
		'expected' => [
			'ok'          => false,
			'kind'        => ClientResult::BUSY,
			'http_status' => 429,
			'has_message' => true,
		],
	],
	'503 gives the busy message' => [
		'config'   => [
			'answer' => [
				'code'    => 503,
				'headers' => [ 'retry-after' => '30' ],
			],
		],
		'expected' => [
			'ok'          => false,
			'kind'        => ClientResult::BUSY,
			'http_status' => 503,
			'has_message' => true,
		],
	],
	'500 gives the error message' => [
		'config'   => [
			'answer' => [
				'code' => 500,
				'body' => 'not json',
			],
		],
		'expected' => [
			'ok'          => false,
			'kind'        => ClientResult::ERROR,
			'http_status' => 500,
			'has_message' => true,
		],
	],
	'redirect gives the error message' => [
		'config'   => [
			'answer' => [
				'code' => 302,
				'body' => '',
			],
		],
		'expected' => [
			'ok'          => false,
			'kind'        => ClientResult::ERROR,
			'http_status' => 302,
			'has_message' => true,
		],
	],
	'testConflictShouldReturnTheRunningJobId' => [
		'config'   => [
			'answer' => [
				'code' => 409,
				'body' => [ 'jobId' => $job_id ],
			],
		],
		'expected' => [
			'job_id' => $job_id,
		],
	],
	'testBusyShouldCarryRetryAfter' => [
		'config'   => [
			'answer' => [
				'code'    => 429,
				'headers' => [ 'retry-after' => '120' ],
			],
		],
		'expected' => [
			'retry_after' => 120,
		],
	],
	'testInvalidShouldCarryTheServiceOptionList' => [
		'config'   => [
			'answer' => [
				'code' => 400,
				'body' => [ 'options' => [ 'nope', 5, 'other' ] ],
			],
		],
		'expected' => [
			'options' => [ 'nope', 'other' ],
		],
	],
	'testTimeoutShouldBeReportedApart' => [
		'config'   => [
			'error' => 'cURL error 28: Operation timed out after 30001 milliseconds',
		],
		'expected' => [
			'kind' => ClientResult::TIMEOUT,
		],
	],
	'a dropped connection after sending: empty reply' => [
		'config'   => [
			'error' => 'cURL error 52: Empty reply from server',
		],
		'expected' => [
			'kind' => ClientResult::TIMEOUT,
		],
	],
	'a dropped connection after sending: recv failure' => [
		'config'   => [
			'error' => 'cURL error 56: Recv failure: Connection reset by peer',
		],
		'expected' => [
			'kind' => ClientResult::TIMEOUT,
		],
	],
	'testALostSendOrAPartialAnswerShouldBeAnUnknownOutcome: send failure' => [
		'config'   => [
			'error' => 'cURL error 55: Send failure',
		],
		'expected' => [
			'kind' => ClientResult::TIMEOUT,
		],
	],
	'testALostSendOrAPartialAnswerShouldBeAnUnknownOutcome: partial answer' => [
		'config'   => [
			'error' => 'cURL error 18: transfer closed with outstanding read data remaining',
		],
		'expected' => [
			'kind' => ClientResult::TIMEOUT,
		],
	],
	'testOtherNetworkErrorsShouldNotBeATimeout' => [
		'config'   => [
			'error' => 'cURL error 6: Could not resolve host',
		],
		'expected' => [
			'kind'             => ClientResult::ERROR,
			'message_contains' => 'Could not resolve host',
		],
	],
	'testStartShouldRefuseWithoutAddressOrToken: no address' => [
		'config'   => [
			'service_url' => null,
		],
		'expected' => [
			'kind'     => ClientResult::REFUSED,
			'no_calls' => true,
		],
	],
	'testStartShouldRefuseWithoutAddressOrToken: no token' => [
		'config'   => [
			'token' => '',
		],
		'expected' => [
			'kind'     => ClientResult::REFUSED,
			'no_calls' => true,
		],
	],
	'testStartShouldRefuseAnInvalidStart201: body without the job id' => [
		'config'   => [
			'answer' => [
				'code' => 201,
				'body' => [ 'other' => 'x' ],
			],
		],
		'expected' => [
			'kind' => ClientResult::INVALID_RESPONSE,
		],
	],
	'testStartShouldRefuseAnInvalidStart201: body not json' => [
		'config'   => [
			'answer' => [
				'code' => 201,
				'body' => 'not json',
			],
		],
		'expected' => [
			'kind' => ClientResult::INVALID_RESPONSE,
		],
	],
	'testNoTokenShouldAppearInAnyReturnedValue: 400 message' => [
		'config'   => [
			'answer' => [
				'code' => 400,
				'body' => [ 'message' => $leak ],
			],
		],
		'expected' => [
			'message_excludes' => [ $token, '<b>' ],
			'message_contains' => '[redacted]',
		],
	],
	'testNoTokenShouldAppearInAnyReturnedValue: 500 message' => [
		'config'   => [
			'answer' => [
				'code' => 500,
				'body' => [ 'message' => $leak ],
			],
		],
		'expected' => [
			'message_excludes' => [ $token, '<b>' ],
			'message_contains' => '[redacted]',
		],
	],
	'testNoTokenShouldAppearInAnyReturnedValue: network error message' => [
		'config'   => [
			'error' => 'failed for ' . $token,
		],
		'expected' => [
			'message_excludes' => [ $token ],
		],
	],
	'testAStartAnsweredWith200IsTheJobThisTokenAlreadyStarted' => [
		'config'   => [
			'answer' => [
				'code' => 200,
				'body' => [ 'jobId' => $job_id ],
			],
		],
		'expected' => [
			'ok'     => true,
			'job_id' => $job_id,
		],
	],
	'testA409SiteBusyHasNoJobAndItsOwnKind' => [
		'config'   => [
			'answer' => [
				'code' => 409,
				'body' => [
					'code'    => 409,
					'error'   => 'site_busy',
					'message' => 'the site is busy with another job',
				],
			],
		],
		'expected' => [
			'kind'             => ClientResult::SITE_BUSY,
			'job_id'           => '',
			'message_contains' => 'another WP Rocket license',
		],
	],
	'testA409JobAlreadyRunningIsAConflictWithTheJob' => [
		'config'   => [
			'answer' => [
				'code' => 409,
				'body' => [
					'code'    => 409,
					'error'   => 'job_already_running',
					'message' => 'a job is already running for this site',
					'jobId'   => $job_id,
				],
			],
		],
		'expected' => [
			'kind'   => ClientResult::CONFLICT,
			'job_id' => $job_id,
		],
	],
	'testStartShouldSendTheContextWhenThereIsOne' => [
		'config'   => [
			'answer'  => [
				'code' => 201,
				'body' => [ 'jobId' => $job_id ],
			],
			'context' => [
				'startedBy' => [
					'userId' => 7,
					'role'   => 'administrator',
				],
				'plugins'   => [
					[
						'name'    => 'Foo Bar',
						'version' => '1.0',
					],
				],
			],
		],
		'expected' => [
			'request' => [
				'body' => [
					'context' => [
						'startedBy' => [
							'userId' => 7,
							'role'   => 'administrator',
						],
						'plugins'   => [
							[
								'name'    => 'Foo Bar',
								'version' => '1.0',
							],
						],
					],
				],
			],
		],
	],
	'testStartShouldSendNoContextWhenItIsEmpty' => [
		'config'   => [
			'answer'  => [
				'code' => 201,
				'body' => [ 'jobId' => $job_id ],
			],
			'context' => [],
		],
		'expected' => [
			'request' => [
				'body_missing' => [ 'context' ],
			],
		],
	],
	'testA400ShouldGiveTheFieldsTheServiceRefused' => [
		'config'   => [
			'answer' => [
				'code' => 400,
				'body' => [
					'error'   => 'validation_error',
					'message' => 'invalid request',
					'errors'  => [
						[
							'field'   => 'context.plugins.3.name',
							'message' => 'may only contain letters',
						],
						[
							'field'   => 'targets',
							'message' => 'x',
						],
						'not an object',
						[ 'message' => 'no field' ],
					],
				],
			],
		],
		'expected' => [
			'kind' => ClientResult::INVALID,
			'data' => [ 'error_fields' => [ 'context.plugins.3.name', 'targets' ] ],
		],
	],
	'testA400WithoutErrorsShouldGiveNoField' => [
		'config'   => [
			'answer' => [
				'code' => 400,
				'body' => [
					'error'   => 'unknown_option',
					'message' => 'unknown options: x',
					'options' => [ 'x' ],
				],
			],
		],
		'expected' => [
			'kind'    => ClientResult::INVALID,
			'options' => [ 'x' ],
			'data'    => [ 'error_fields' => [] ],
		],
	],
];
