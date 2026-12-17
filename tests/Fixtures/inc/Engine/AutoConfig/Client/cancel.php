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
	'testCancelShouldMapAnAcceptedCancel' => [
		'config'   => [
			'answer' => [
				'code' => 202,
				'body' => [ 'cancelRequested' => true ],
			],
		],
		'expected' => [
			'ok'      => true,
			'request' => [
				'method'   => 'POST',
				'url'      => 'https://service.example.com/jobs/' . $job_id . '/cancel',
				'headers'  => [
					'Authorization' => 'Bearer header.payload.signature-TOKEN',
					'Content-Type'    => 'application/json',
				],
				'body_raw' => '{}',
			],
		],
	],
	'testCancelShouldMapAFinishedJob' => [
		'config'   => [
			'answer' => [
				'code' => 409,
				'body' => [ 'error' => 'job_finished' ],
			],
		],
		'expected' => [
			'kind' => ClientResult::FINISHED,
		],
	],
	'testCancelShouldMapAMissingJob' => [
		'config'   => [
			'answer' => [ 'code' => 404 ],
		],
		'expected' => [
			'kind' => ClientResult::NOT_FOUND,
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
];
