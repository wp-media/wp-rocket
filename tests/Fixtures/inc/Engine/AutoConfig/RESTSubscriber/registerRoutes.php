<?php

return [
	'testShouldRegisterTheConsentRoute' => [
		'config'   => [ 'route' => '/wp-rocket/v1/auto-config/consent' ],
		'expected' => [ 'methods' => [ 'POST' ] ],
	],
	'testShouldRegisterTheStartRoute'   => [
		'config'   => [ 'route' => '/wp-rocket/v1/auto-config/jobs' ],
		'expected' => [ 'methods' => [ 'POST' ] ],
	],
	'testShouldRegisterTheStatusRoute'  => [
		'config'   => [ 'route' => '/wp-rocket/v1/auto-config/jobs(?:/(?P<job_id>{job_id}))?' ],
		'expected' => [ 'methods' => [ 'GET' ] ],
	],
	'testShouldRegisterTheCancelRoute'  => [
		'config'   => [ 'route' => '/wp-rocket/v1/auto-config/jobs(?:/(?P<job_id>{job_id}))?/cancel' ],
		'expected' => [ 'methods' => [ 'POST' ] ],
	],
];
