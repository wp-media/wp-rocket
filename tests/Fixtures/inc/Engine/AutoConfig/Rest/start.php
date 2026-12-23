<?php

return [
	'testStartShouldPassTheOptionsWithoutChangingThemAndIgnoreThePages' => [
		'config'   => [
			'params' => [
				'options' => "Minify_CSS,\ndelay_js",
				// The pages are chosen by the plugin: a posted value is accepted and never passed on.
				'pages'   => "\n/caf%C3%A9/\n/a/",
			],
		],
		'expected' => [
			'status' => 409,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', "Minify_CSS,\ndelay_js" ],
				'return' => [ 'success' => false, 'code' => 'busy' ],
			],
		],
	],
	'testStartShouldPassEmptyFieldsWhenNothingIsSent' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 201,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => true, 'code' => 'started' ],
			],
		],
	],
	'testAFieldThatIsNotATextShouldBeIgnored' => [
		'config'   => [ 'params' => [ 'options' => [ 'a' ] ] ],
		'expected' => [
			'status' => 201,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => true, 'code' => 'started' ],
			],
		],
	],
	'testStartFailing_unavailable_ShouldAnswer503' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 503,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'unavailable' ],
			],
		],
	],
	'testStartFailing_invalid_options_ShouldAnswer400' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 400,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'invalid_options' ],
			],
		],
	],
	'testStartFailing_active_ShouldAnswer409' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 409,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'active' ],
			],
		],
	],
	'testStartFailing_timeout_ShouldAnswer504' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 504,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'timeout' ],
			],
		],
	],
	'testStartFailing_conflict_ShouldAnswer409' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 409,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'conflict' ],
			],
		],
	],
	'testStartFailing_invalid_ShouldAnswer400' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 400,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'invalid' ],
			],
		],
	],
	'testStartFailing_unauthorized_ShouldAnswer502' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 502,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'unauthorized' ],
			],
		],
	],
	'testStartFailing_wap_client_consent_required_ShouldAnswer400' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 400,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'wap_client_consent_required' ],
			],
		],
	],
	'testStartFailing_error_ShouldAnswer502' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 502,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'error' ],
			],
		],
	],
	'testStartFailing_something_new_ShouldAnswer500' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 500,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'something_new' ],
			],
		],
	],
	'testStartFailing_start_lost_ShouldAnswer409' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 409,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'start_lost' ],
			],
		],
	],
	'testStartFailing_start_expired_ShouldAnswer409' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 409,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'start_expired' ],
			],
		],
	],
	'testStartFailing_site_busy_ShouldAnswer409' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 409,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'site_busy' ],
			],
		],
	],
	'testStartFailing_wap_grnd_issuer_unreachable_ShouldAnswer503' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 503,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'wap_grnd_issuer_unreachable' ],
			],
		],
	],
	'testStartFailing_auto_config_no_licence_ShouldAnswer503' => [
		'config'   => [ 'params' => [] ],
		'expected' => [
			'status' => 503,
			'action' => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [ 'success' => false, 'code' => 'auto_config_no_licence' ],
			],
		],
	],
	'testTheJobRowsOfAnAnswerShouldCarryTheLogAddress' => [
		'config'   => [
			'display' => true,
			'params'  => [],
		],
		'expected' => [
			'status'      => 201,
			'log_address' => 'wp-rocket/v1/auto-config/jobs/CONFIG--01HZX0000000000000000000AA/log?_wpnonce=abc123',
			'action'      => [
				'method' => 'start',
				'args'   => [ 7, 'admin', '' ],
				'return' => [
					'success' => true,
					'job'     => [ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'started' => 10, 'state' => 'running', 'summary' => null ],
					'jobs'    => [
						[ 'id' => 'CONFIG--01HZX0000000000000000000AA', 'started' => 10, 'state' => 'running', 'summary' => null ],
						[ 'id' => '', 'started' => 10, 'state' => 'starting', 'summary' => null ],
					],
				],
			],
		],
	],
];
