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
];
