<?php

use WP_Rocket\Engine\AutoConfig\ClientResult;

$job_id = 'CONFIG--01HZX0000000000000000000AA';
$kept   = [
	'id'          => $job_id,
	'service_url' => 'https://service.example.com',
	'started'     => 1000,
	'state'       => 'final',
];

$invalid = 'This is not a valid job id.';

$failure = function ( $kind, $status, $body, $data = [ 'message' => 'from client' ] ) use ( $job_id, $kept ) {
	return [
		'config'   => [
			'id'     => $job_id,
			'kept'   => $kept,
			'result' => [
				'kind' => $kind,
				'data' => $data,
			],
		],
		'expected' => [
			'asks_store' => true,
			'status'     => $status,
			'body'       => $body,
		],
	];
};

return [
	'testShouldRefuseAnEmptyId' => [
		'config'   => [ 'id' => '' ],
		'expected' => [ 'status' => 400, 'body' => $invalid ],
	],
	'testShouldRefuseAnIdThatIsTooShort' => [
		'config'   => [ 'id' => 'CONFIG--short' ],
		'expected' => [ 'status' => 400, 'body' => $invalid ],
	],
	'testShouldRefuseAnIdInLowerCase' => [
		'config'   => [ 'id' => 'config--01HZX0000000000000000000AA' ],
		'expected' => [ 'status' => 400, 'body' => $invalid ],
	],
	'testShouldRefuseAnIdWithATrailingNewline' => [
		'config'   => [ 'id' => $job_id . "\n" ],
		'expected' => [ 'status' => 400, 'body' => $invalid ],
	],
	'testShouldRefuseAnIdWithAPathInFront' => [
		'config'   => [ 'id' => '../' . $job_id ],
		'expected' => [ 'status' => 400, 'body' => $invalid ],
	],
	'testShouldAnswer400AndCallNothingWhenTheLicenseEmailIsEmpty' => [
		'config'   => [
			'id'    => $job_id,
			'email' => '  ',
			'kept'  => $kept,
		],
		'expected' => [
			'asks_store' => true,
			'status'     => 400,
			'body'       => 'The WP Rocket license email is empty, so the service cannot tell whose job this is.',
		],
	],
	'testShouldRefuseAJobThatIsNotKept' => [
		'config'   => [ 'id' => $job_id ],
		'expected' => [
			'asks_store' => true,
			'status'     => 404,
			'body'       => 'This job is not in the list of this site.',
		],
	],
	'testShouldShowTheJobAndTheScrubbedAnswer' => [
		'config'   => [
			'id'     => $job_id,
			'kept'   => $kept,
			'result' => [
				'kind' => ClientResult::OK,
				'data' => [
					'data' => [
						'state'      => 'succeeded',
						'log'        => 'key ab/c"d12',
						'ab/c"d12'   => 'x',
					],
				],
			],
		],
		'expected' => [
			'asks_store' => true,
			'status'     => 200,
			'body'       => "Job: CONFIG--01HZX0000000000000000000AA\nStarted: 2026-01-01 10:00:00 UTC\nState: Finished\n\n"
				. "{\n    \"state\": \"succeeded\",\n    \"log\": \"key [redacted]\",\n    \"[redacted]\": \"x\"\n}",
		],
	],
	'testTheServiceNotKnowingTheJobShouldGetItsOwnText' => $failure(
		ClientResult::NOT_FOUND,
		404,
		'The service no longer has this job, or the license email changed (404).'
	),
	'testATooLargeLogShouldGetItsOwnText' => $failure(
		ClientResult::TOO_LARGE,
		413,
		'The log is too large to show here; read it with the API.'
	),
	'testATimeoutShouldKeepTheClientMessage' => $failure( ClientResult::TIMEOUT, 504, 'from client' ),
	'testARefusalShouldKeepTheClientMessage' => $failure( ClientResult::REFUSED, 502, 'from client' ),
	'testAnInvalidAnswerShouldKeepTheClientMessage' => $failure( ClientResult::INVALID, 502, 'from client' ),
	'testABusyServiceShouldKeepTheClientMessage' => $failure( ClientResult::BUSY, 502, 'from client' ),
	'testTheUnreachableServiceShouldGetAFixedTextWithoutHostOrPort' => $failure(
		ClientResult::ERROR,
		502,
		'The service could not be reached.',
		[ 'message' => 'The service could not be reached: Failed to connect to localhost port 8444' ]
	),
	'testAnUnexpectedServiceStatusShouldKeepTheClientMessage' => $failure(
		ClientResult::ERROR,
		502,
		'from client',
		[ 'http_status' => 500, 'message' => 'from client' ]
	),
];
