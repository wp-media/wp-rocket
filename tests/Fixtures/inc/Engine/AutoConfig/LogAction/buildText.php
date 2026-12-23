<?php

use WP_Rocket\Engine\AutoConfig\ClientResult;

$job_id   = 'CONFIG--01HZX0000000000000000000AA';
$pretty   = "Job: $job_id\nStarted: 2026-01-01 10:00:00 UTC\nState: Finished\n\n{\n    \"state\": \"succeeded\"\n}";
$ok_json  = [
	'kind' => ClientResult::OK,
	'data' => [ 'data' => [ 'state' => 'succeeded' ] ],
];
$log_text = "2026-01-02 03:04:05 UTC  INFO   Test started · ID $job_id\n"
	. "2026-01-02 03:04:05 UTC  INFO   Settings to test (2): lazyload_iframes, not_in_the_map\n"
	. "2026-01-02 03:04:05 UTC  INFO   Active plugins (1): lazyload_iframes 1.0\n"
	. "2026-01-02 03:04:09 UTC  INFO   lazyload_iframes · safe to use\n"
	. "2026-01-02 03:04:10 UTC  INFO   key ab/c\"d12 was here\n";

$failure = function ( $format, $kind, $status, $body, $data = [ 'message' => 'from client' ] ) {
	return [
		'config'   => [
			'format' => $format,
			'result' => [
				'kind' => $kind,
				'data' => $data,
			],
		],
		'expected' => [
			'status' => $status,
			'body'   => $body,
		],
	];
};

return [
	'testNoFormatShouldGiveTheJobAsPrettyJson' => [
		'config'   => [ 'result' => $ok_json ],
		'expected' => [ 'status' => 200, 'body' => $pretty ],
	],
	'testTheJsonFormatShouldGiveTheSameAnswerAsNoFormat' => [
		'config'   => [ 'format' => 'json', 'result' => $ok_json ],
		'expected' => [ 'status' => 200, 'body' => $pretty ],
	],
	'testAnUnknownFormatShouldGiveTheSameAnswerAsNoFormat' => [
		'config'   => [ 'format' => 'jsonl', 'result' => $ok_json ],
		'expected' => [ 'status' => 200, 'body' => $pretty ],
	],
	'testTheTextFormatShouldGiveTheScrubbedLogWithLabelsOnTheOptionLinesOnly' => [
		'config'   => [
			'format' => 'text',
			'result' => [
				'kind' => ClientResult::OK,
				'data' => [ 'data' => [ 'text' => $log_text ] ],
			],
		],
		'expected' => [
			'status' => 200,
			'body'   => "2026-01-02 03:04:05 UTC  INFO   Test started · ID $job_id\n"
				. "2026-01-02 03:04:05 UTC  INFO   Settings to test (2): Enable for iframes and videos, not_in_the_map\n"
				. "2026-01-02 03:04:05 UTC  INFO   Active plugins (1): lazyload_iframes 1.0\n"
				. "2026-01-02 03:04:09 UTC  INFO   Enable for iframes and videos · safe to use\n"
				. "2026-01-02 03:04:10 UTC  INFO   key [redacted] was here\n",
		],
	],
	'testTheTextFormatShouldKeepTheJsonErrorTextForATooLargeLog' => $failure( 'text', ClientResult::TOO_LARGE, 413, 'The log is too large to show here; read it with the API.' ),
	'testTheTextFormatShouldSayThatTheLogIsNotAvailableOnA404' => $failure(
		'text',
		ClientResult::NOT_FOUND,
		404,
		'This log is not available: the job is no longer on the service, or the service does not support readable logs yet.'
	),
	'testTheJsonFormatShouldKeepItsOwn404Text' => $failure(
		'json',
		ClientResult::NOT_FOUND,
		404,
		'The service does not have this job, or it belongs to another license or site (404).'
	),
	'testTheTextFormatShouldGiveAGenericTextOnAnInvalidFormat' => $failure(
		'text',
		ClientResult::INVALID,
		502,
		'The service could not give the log in this format.',
		[ 'message' => 'The service refused the request (400). format must be text or jsonl' ]
	),
	'testTheTextFormatShouldKeepTheClientMessageOnATimeout' => $failure( 'text', ClientResult::TIMEOUT, 504, 'from client' ),
	'testTheTextFormatShouldRefuseAnAnswerThatIsNotAText' => $failure( 'text', ClientResult::INVALID_RESPONSE, 502, 'from client' ),
	'testTheTextFormatShouldGiveAFixedTextWithoutHostOrPortWhenTheServiceIsDown' => $failure(
		'text',
		ClientResult::ERROR,
		502,
		'The service could not be reached.',
		[ 'message' => 'The service could not be reached: Failed to connect to localhost port 8444' ]
	),
];
