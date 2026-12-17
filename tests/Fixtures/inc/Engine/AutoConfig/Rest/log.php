<?php

$id = 'CONFIG--01HZX0000000000000000000AA';

return [
	'testShouldReturnTheTextOfTheJob' => [
		'config'   => [ 'params' => [ 'job_id' => $id ] ],
		'expected' => [
			'id'     => $id,
			'answer' => [ 'status' => 200, 'body' => "Job: $id" ],
			'status' => 200,
			'body'   => "Job: $id",
		],
	],
	'testAnInvalidIdShouldAnswer400' => [
		'config'   => [ 'params' => [ 'job_id' => 'nope' ] ],
		'expected' => [
			'id'     => 'nope',
			'answer' => [ 'status' => 400, 'body' => 'This is not a valid job id.' ],
			'status' => 400,
			'body'   => 'This is not a valid job id.',
		],
	],
	'testAnUnknownJobShouldAnswer404' => [
		'config'   => [ 'params' => [ 'job_id' => $id ] ],
		'expected' => [
			'id'     => $id,
			'answer' => [ 'status' => 404, 'body' => 'This job is not in the list of this site.' ],
			'status' => 404,
			'body'   => 'This job is not in the list of this site.',
		],
	],
	'testATooLargeLogShouldAnswer413' => [
		'config'   => [ 'params' => [ 'job_id' => $id ] ],
		'expected' => [
			'id'     => $id,
			'answer' => [ 'status' => 413, 'body' => 'too large' ],
			'status' => 413,
			'body'   => 'too large',
		],
	],
	'testAServiceFailureShouldAnswer502' => [
		'config'   => [ 'params' => [ 'job_id' => $id ] ],
		'expected' => [
			'id'     => $id,
			'answer' => [ 'status' => 502, 'body' => 'The service could not be reached.' ],
			'status' => 502,
			'body'   => 'The service could not be reached.',
		],
	],
	'testATimeoutShouldAnswer504' => [
		'config'   => [ 'params' => [ 'job_id' => $id ] ],
		'expected' => [
			'id'     => $id,
			'answer' => [ 'status' => 504, 'body' => 'timeout' ],
			'status' => 504,
			'body'   => 'timeout',
		],
	],
	'testTheFieldsArgumentOfCoreShouldBeDropped' => [
		'config'   => [ 'params' => [ 'job_id' => $id, '_fields' => 'x' ] ],
		'expected' => [
			'id'     => $id,
			'answer' => [ 'status' => 200, 'body' => "Job: $id" ],
			'status' => 200,
			'body'   => "Job: $id",
		],
	],
	'testAJobIdThatIsNotATextShouldBeAskedAsEmpty' => [
		'config'   => [ 'params' => [ 'job_id' => [ 'a' ] ] ],
		'expected' => [
			'id'     => '',
			'answer' => [ 'status' => 400, 'body' => 'bad' ],
			'status' => 400,
			'body'   => 'bad',
		],
	],
	'testTheTextFormatShouldBeAskedToTheLogAction' => [
		'config'   => [ 'params' => [ 'job_id' => $id, 'format' => 'text' ] ],
		'expected' => [
			'id'     => $id,
			'format' => 'text',
			'answer' => [ 'status' => 200, 'body' => 'readable' ],
			'status' => 200,
			'body'   => 'readable',
		],
	],
	'testTheJsonFormatShouldBeAskedAsJson' => [
		'config'   => [ 'params' => [ 'job_id' => $id, 'format' => 'json' ] ],
		'expected' => [
			'id'     => $id,
			'format' => 'json',
			'answer' => [ 'status' => 200, 'body' => "Job: $id" ],
			'status' => 200,
			'body'   => "Job: $id",
		],
	],
	'testAnyOtherFormatShouldFallBackToJson' => [
		'config'   => [ 'params' => [ 'job_id' => $id, 'format' => [ 'text' ] ] ],
		'expected' => [
			'id'     => $id,
			'format' => 'json',
			'answer' => [ 'status' => 200, 'body' => "Job: $id" ],
			'status' => 200,
			'body'   => "Job: $id",
		],
	],
];
