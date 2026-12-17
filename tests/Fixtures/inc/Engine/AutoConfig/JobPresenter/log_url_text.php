<?php

return [
	'testLogUrlTextShouldBeTheLogUrlWithTheTextFormat' => [
		'config'   => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ],
		'expected' => 'https://site.example.com/wp-json/wp-rocket/v1/auto-config/jobs/CONFIG--01HZX0000000000000000000AA/log?_wpnonce=abc123&format=text',
	],
	'testLogUrlTextShouldBeEmptyWithoutAServiceJobId' => [
		'config'   => [ 'job_id' => '' ],
		'expected' => '',
	],
	'testLogUrlTextShouldBeEmptyWithABadJobId' => [
		'config'   => [ 'job_id' => 'job-1' ],
		'expected' => '',
	],
];
