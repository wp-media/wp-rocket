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
	'testJobShouldReturnTheDecodedAnswerWithItsOwnLimitAndTimeout' => [
		'config'   => [
			'answer' => $ok_answer,
		],
		'expected' => [
			'ok'      => true,
			'data'    => $status_body,
			'request' => [
				'args' => [
					'limit_response_size' => 2097152,
					'timeout'             => 10,
				],
			],
		],
	],
	'testJobShouldRefuseABodyAtItsLimit' => [
		'config'   => [
			'answer' => [
				'code'   => 200,
				'body'   => '',
				'pad_to' => Client::JOB_LIMIT,
			],
		],
		'expected' => [
			'kind' => ClientResult::TOO_LARGE,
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
];
