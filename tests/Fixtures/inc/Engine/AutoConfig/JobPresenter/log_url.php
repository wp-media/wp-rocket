<?php

return [
	'testLogUrlShouldPointToTheLogActionWithTheJobAndANonce' => [
		'config'   => [ 'job_id' => 'CONFIG--01HZX0000000000000000000AA' ],
		'expected' => 'https://site.example.com/wp-admin/admin-ajax.php?action=rocket_auto_config_log&job=CONFIG--01HZX0000000000000000000AA&_ajax_nonce=abc123',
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
