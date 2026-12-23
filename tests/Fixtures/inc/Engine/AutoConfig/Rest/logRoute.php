<?php

return [
	'testShouldGiveThePlainTextOfTheJobAndServeItAsText'                    => [
		'config'   => [
			'http' => [ 'status' => 200, 'body' => '{"state":"succeeded","steps":["a","b"]}' ],
		],
		'expected' => [
			'status'        => 200,
			'body'          => "Job: CONFIG--01HZX0000000000000000000AA\nStarted: {started}\nState: Finished\n\n{\n    \"state\": \"succeeded\",\n    \"steps\": [\n        \"a\",\n        \"b\"\n    ]\n}",
			'sends_token' => true,
		],
	],
	'testTheLicenseKeyShouldBeAbsentFromTheOutput'                          => [
		'config'   => [
			'http' => [ 'status' => 200, 'body' => [ 'log' => 'sent key {key} to the site', '{key}' => 'as a key' ] ],
		],
		'expected' => [
			'status'       => 200,
			'contains'     => [ 'sent key [redacted] to the site' ],
			'not_contains' => [ '{key}' ],
		],
	],
	'testTheTextShouldBeEscapedWhenThePlainTextHeadersCannotBeSent'         => [
		'config'   => [
			'headers' => false,
			'http'    => [ 'status' => 200, 'body' => '{"log":"<script>alert(1)</script>"}' ],
		],
		'expected' => [
			'status'       => 200,
			'contains'     => [ '&lt;script&gt;' ],
			'not_contains' => [ '<script>' ],
		],
	],
	'testTheFieldsArgumentOfCoreShouldNotBreakTheLog'                       => [
		'config'   => [
			'query' => [ '_fields' => 'x' ],
			'http'  => [ 'status' => 200, 'body' => '{"state":"succeeded"}' ],
		],
		'expected' => [
			'status'   => 200,
			'contains' => [ 'State: Finished' ],
		],
	],
	'testShouldAnswer404ForAJobThatIsNotKeptAndCallNothing'                 => [
		'config'   => [ 'job' => 'CONFIG--01HZX0000000000000000000BB' ],
		'expected' => [
			'status'   => 404,
			'body'     => 'This job is not in the list of this site.',
			'requests' => 0,
		],
	],
	'testAJobIdThatDoesNotMatchThePatternShouldMatchNoRouteAndCallNothing'  => [
		'config'   => [ 'job' => 'not-a-job' ],
		'expected' => [ 'status' => 404, 'code' => 'rest_no_route' ],
	],
	'testShouldAnswer404WhenTheServiceNoLongerKnowsTheJob'                  => [
		'config'   => [
			'http' => [ 'status' => 404, 'body' => '{"message":"not found"}' ],
		],
		'expected' => [
			'status' => 404,
			'body'   => 'The service does not have this job, or it belongs to another license or site (404).',
		],
	],
	'testShouldAnswer502WhenTheServiceCannotBeReached'                      => [
		'config'   => [
			'http' => [ 'error' => 'Could not resolve host: service.example.com' ],
		],
		'expected' => [
			'status' => 502,
			'body'   => 'The service could not be reached.',
		],
	],
	'testWithoutAFormatTheOutputShouldBeThePrettyJsonOfTheJobAsBefore'     => [
		'config'   => [
			'query' => [],
			'http'  => [ 'status' => 200, 'body' => '{"state":"succeeded"}' ],
		],
		'expected' => [
			'status'   => 200,
			'body'     => "Job: CONFIG--01HZX0000000000000000000AA\nStarted: {started}\nState: Finished\n\n{\n    \"state\": \"succeeded\"\n}",
			'accept'   => 'application/json',
			'requests' => 1,
		],
	],
	'testTheJsonFormatShouldGiveTheSameOutputAsNoFormat'                    => [
		'config'   => [
			'query' => [ 'format' => 'json' ],
			'http'  => [ 'status' => 200, 'body' => '{"state":"succeeded"}' ],
		],
		'expected' => [
			'status'   => 200,
			'body'     => "Job: CONFIG--01HZX0000000000000000000AA\nStarted: {started}\nState: Finished\n\n{\n    \"state\": \"succeeded\"\n}",
			'accept'   => 'application/json',
			'requests' => 1,
		],
	],
	'testAnUnknownFormatShouldBeRefusedByTheRouteAndCallNothing'            => [
		'config'   => [ 'query' => [ 'format' => 'xml' ] ],
		'expected' => [ 'status' => 400, 'code' => 'rest_invalid_param' ],
	],
	'testTheTextFormatShouldGiveTheReadableLogWithLabelsAndServeItAsText'   => [
		'config'   => [
			'query' => [ 'format' => 'text' ],
			'http'  => [
				'status'       => 200,
				'content_type' => 'text/plain; charset=utf-8',
				'body'         => "2026-01-02 03:04:05 UTC  INFO   Test started · ID CONFIG--01HZX0000000000000000000AA\n2026-01-02 03:04:06 UTC  INFO   lazyload_iframes · safe to use\n2026-01-02 03:04:07 UTC  INFO   key {key}\n",
			],
		],
		'expected' => [
			'status'        => 200,
			'body'          => "2026-01-02 03:04:05 UTC  INFO   Test started · ID CONFIG--01HZX0000000000000000000AA\n2026-01-02 03:04:06 UTC  INFO   Enable for iframes and videos · safe to use\n2026-01-02 03:04:07 UTC  INFO   key [redacted]\n",
			'not_contains'  => [ '{key}' ],
			'sends_token'   => true,
			'accept'        => 'text/plain',
			'requests'      => 1,
		],
	],
	'testTheTextFormatShouldBeEscapedWhenThePlainTextHeadersCannotBeSent'   => [
		'config'   => [
			'headers' => false,
			'query'   => [ 'format' => 'text' ],
			'http'    => [ 'status' => 200, 'content_type' => 'text/plain', 'body' => '2026-01-02 03:04:05 UTC  INFO   <script>alert(1)</script>' ],
		],
		'expected' => [
			'status'       => 200,
			'contains'     => [ '&lt;script&gt;' ],
			'not_contains' => [ '<script>' ],
		],
	],
	'testTheTextFormatShouldNeverShowAnHtmlPageOfAProxy'                    => [
		'config'   => [
			'query' => [ 'format' => 'text' ],
			'http'  => [ 'status' => 200, 'content_type' => 'text/html', 'body' => '<html>Bad gateway</html>' ],
		],
		'expected' => [
			'status'       => 502,
			'not_contains' => [ 'Bad gateway', '<html>' ],
		],
	],
	'testTheTextFormatShouldSayWhenTheServiceDoesNotKnowTheLog'             => [
		'config'   => [
			'query' => [ 'format' => 'text' ],
			'http'  => [ 'status' => 404, 'content_type' => 'text/html', 'body' => '<html>Cannot GET</html>' ],
		],
		'expected' => [
			'status' => 404,
			'body'   => 'This log is not available: the job is no longer on the service, or the service does not support readable logs yet.',
		],
	],
	'testTheTextFormatShouldAnswerWithAFixedTextWhenTheServiceIsDown'       => [
		'config'   => [
			'query' => [ 'format' => 'text' ],
			'http'  => [ 'error' => 'Could not resolve host: service.example.com' ],
		],
		'expected' => [
			'status'       => 502,
			'body'         => 'The service could not be reached.',
			'not_contains' => [ 'service.example.com' ],
		],
	],
	'testTheTextFormatOfAJobThatIsNotKeptShouldAnswer404AndCallNothing'     => [
		'config'   => [
			'job'   => 'CONFIG--01HZX0000000000000000000BB',
			'query' => [ 'format' => 'text' ],
		],
		'expected' => [
			'status'   => 404,
			'body'     => 'This job is not in the list of this site.',
			'requests' => 0,
		],
	],
];
