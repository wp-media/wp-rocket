<?php

use WP_Rocket\Engine\AutoConfig\Client;
use WP_Rocket\Engine\AutoConfig\ClientResult;

$job_id = 'CONFIG--01HZX0000000000000000000AA';
$text   = "2026-01-02 03:04:05 UTC  INFO   Test started · ID $job_id\n2026-01-02 03:04:06 UTC  INFO   Site: https://site.example.com\n";
$answer = function ( $code, $body, $headers = [ 'content-type' => 'text/plain; charset=utf-8' ] ) {
	return [
		'code'    => $code,
		'body'    => $body,
		'headers' => $headers,
	];
};

return [
	'testLogShouldReturnTheTextWithItsOwnRequest' => [
		'config'   => [ 'answer' => $answer( 200, $text ) ],
		'expected' => [
			'ok'      => true,
			'data'    => [ 'text' => $text ],
			'request' => [
				'method'  => 'GET',
				'url'     => 'https://service.example.com/jobs/' . $job_id . '/log?format=text',
				'args'    => [
					'limit_response_size' => 2097152,
					'timeout'             => 10,
					'redirection'         => 0,
				],
				'headers' => [
					'Accept'        => 'text/plain',
					'Authorization' => 'Bearer header.payload.signature-TOKEN',
				],
				'headers_missing' => [ 'x-license-email' ],
			],
		],
	],
	'testLogShouldAcceptAContentTypeInAnyCase' => [
		'config'   => [ 'answer' => $answer( 200, $text, [ 'content-type' => 'Text/Plain' ] ) ],
		'expected' => [ 'ok' => true ],
	],
	'testLogShouldRefuseAnHtmlPageOfAProxy' => [
		'config'   => [ 'answer' => $answer( 200, '<html><body>Bad gateway page</body></html>', [ 'content-type' => 'text/html; charset=utf-8' ] ) ],
		'expected' => [
			'kind'         => ClientResult::INVALID_RESPONSE,
			'data_excludes' => [ 'Bad gateway' ],
		],
	],
	'testLogShouldRefuseAJsonAnswer' => [
		'config'   => [ 'answer' => $answer( 200, '{"a":1}', [ 'content-type' => 'application/json' ] ) ],
		'expected' => [ 'kind' => ClientResult::INVALID_RESPONSE ],
	],
	'testLogShouldRefuseAnAnswerWithoutContentType' => [
		'config'   => [ 'answer' => $answer( 200, $text, [] ) ],
		'expected' => [ 'kind' => ClientResult::INVALID_RESPONSE ],
	],
	'testLogShouldRefuseAnEmptyText' => [
		'config'   => [ 'answer' => $answer( 200, "  \n" ) ],
		'expected' => [ 'kind' => ClientResult::INVALID_RESPONSE ],
	],
	'testLogShouldRefuseABodyAtItsLimit' => [
		'config'   => [
			'answer' => [
				'code'    => 200,
				'body'    => '',
				'pad_to'  => Client::JOB_LIMIT,
				'headers' => [ 'content-type' => 'text/plain' ],
			],
		],
		'expected' => [ 'kind' => ClientResult::TOO_LARGE ],
	],
	'testLogShouldReportANotFoundJob' => [
		'config'   => [ 'answer' => $answer( 404, '{"error":"not_found","message":"job not found"}', [ 'content-type' => 'application/json' ] ) ],
		'expected' => [
			'kind'        => ClientResult::NOT_FOUND,
			'http_status' => 404,
		],
	],
	'testLogShouldReportAnOldServiceThatDoesNotKnowTheRoute' => [
		'config'   => [ 'answer' => $answer( 404, '<html>Cannot GET</html>', [ 'content-type' => 'text/html' ] ) ],
		'expected' => [ 'kind' => ClientResult::NOT_FOUND ],
	],
	'testLogShouldReportAnUnreachableServiceWithoutTheHost' => [
		'config'   => [ 'error' => 'cURL error 6: Could not resolve host: service.example.com' ],
		'expected' => [
			'kind'             => ClientResult::ERROR,
			'http_status'      => 0,
			'message_contains' => 'could not be reached',
		],
	],
	'testLogShouldReportATimeout' => [
		'config'   => [ 'error' => 'cURL error 28: Operation timed out' ],
		'expected' => [ 'kind' => ClientResult::TIMEOUT ],
	],
	'testLogShouldRefuseASavedAddressThatDoesNotMatchBeforeAnyRequest' => [
		'config'   => [
			'saved_url' => 'https://evil.example.org',
			'answer'    => $answer( 200, $text ),
		],
		'expected' => [
			'kind'     => ClientResult::REFUSED,
			'no_calls' => true,
		],
	],
	'testLogShouldReadTheFieldsOfAnInvalidFormatAnswer' => [
		'config'   => [ 'answer' => $answer( 400, '{"error":"invalid_format","message":"format must be text or jsonl"}', [ 'content-type' => 'application/json' ] ) ],
		'expected' => [
			'kind'        => ClientResult::INVALID,
			'http_status' => 400,
		],
	],
];
