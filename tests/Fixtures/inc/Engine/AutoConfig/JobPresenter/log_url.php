<?php

return [
	'testLogUrlShouldPointToTheLogRouteWithTheJobAndANonce' => [
		'config'   => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ],
		'expected' => 'https://site.example.com/wp-json/wp-rocket/v1/auto-config/jobs/CONFIG--01HZX0000000000000000000AA/log?_wpnonce=abc123',
	],
	'testLogUrlShouldBeEmptyWithoutAValidServiceJobIdNoServiceJobId' => [
		'config'   => [ 'job_id' => '' ],
		'expected' => '',
	],
	'testLogUrlShouldBeEmptyWithoutAValidServiceJobIdBadFormat' => [
		'config'   => [ 'job_id' => 'job-1' ],
		'expected' => '',
	],
	'testLogUrlShouldBeEmptyWithoutAValidServiceJobIdLowercase' => [
		'config'   => [ 'job_id' => 'config--01hzx0000000000000000000aa' ],
		'expected' => '',
	],
];
