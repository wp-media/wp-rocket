<?php

$page_row = static function ( string $url ): array {
	return [
		'url'        => $url,
		'title'      => 'Page',
		'is_mobile'  => true,
		'job_id'     => 'test_scheme',
		'status'     => 'in-progress',
		'score'      => '',
		'report_url' => '',
		'is_blurred' => 0,
		'data'       => '{"status":"running"}',
	];
};

// Successful SaaS resubmission.
$ok = [
	'response' => [ 'code' => 200 ],
	'body'     => wp_json_encode( [ 'success' => true, 'uuid' => 'test-uuid-retest', 'code' => 200 ] ),
];

return [
	'testShouldReturnWPErrorWhenNoPermissions' => [
		'config'   => [
			'has_permission' => false,
			'input'          => [
				'url' => 'https://example.com/test-page',
			],
			'existing_items' => [],
		],
		'expected' => [
			'is_error'   => true,
			'success'    => false,
			'status'     => 'failed',
			'hook_fired' => false,
		],
	],

	'testShouldReturnNotFoundWhenUrlNotTracked' => [
		'config'   => [
			'has_permission' => true,
			'input'          => [
				'url' => 'https://example.com/not-tracked',
			],
			'existing_items' => [],
		],
		'expected' => [
			'is_error'   => false,
			'success'    => false,
			'status'     => 'not_found',
			'error'      => 'URL is not tracked by Rocket Insights.',
			'hook_fired' => false,
		],
	],

	'testShouldReturnRunningWhenTestInProgress' => [
		'config'   => [
			'has_permission' => true,
			'input'          => [
				'url' => 'https://example.com/in-progress-page',
			],
			'existing_items' => [
				[
					'url'        => 'https://example.com/in-progress-page',
					'title'      => 'In Progress Page',
					'is_mobile'  => true,
					'job_id'     => 'in-progress-job-id',
					'status'     => 'in-progress',
					'score'      => '',
					'report_url' => '',
					'is_blurred' => 0,
					'data'       => '{"status":"running"}',
				],
			],
		],
		'expected' => [
			'is_error'   => false,
			'success'    => true,
			'status'     => 'running',
			'error'      => '',
			'hook_fired' => false,
		],
	],

	'testShouldRetestSuccessfully' => [
		'config'   => [
			'has_permission' => true,
			'input'          => [
				'url' => 'https://example.com/completed-page',
			],
			'existing_items' => [
				[
					'url'        => 'https://example.com/completed-page',
					'title'      => 'Completed Page',
					'is_mobile'  => true,
					'job_id'     => 'old-job-id',
					'status'     => 'completed',
					'score'      => '85',
					'report_url' => 'https://example.com/report',
					'is_blurred' => 0,
					'data'       => '{"status":"complete"}',
				],
			],
			'http'           => [
				'https://saas.wp-rocket.me/performance/' => $ok,
			],
		],
		'expected' => [
			'is_error'           => false,
			'success'            => true,
			'status'             => 'triggered',
			'error'              => '',
			'hook_fired'         => true,
			'stale_fields_cleared' => true,
		],
	],

	'testShouldFindHttpsRowWhenUrlHasNoSchemeOnHttpsHome' => [
		'config'   => [
			'has_permission' => true,
			'home'           => 'https://example.org',
			'input'          => [ 'url' => 'example.org/page' ],
			'existing_items' => [ $page_row( 'https://example.org/page' ) ],
		],
		'expected' => [
			'is_error'   => false,
			'success'    => true,
			'status'     => 'running',
			'error'      => '',
			'hook_fired' => false,
		],
	],

	'testShouldFindHttpsRowWhenUrlIsHttpOnHttpsHome' => [
		'config'   => [
			'has_permission' => true,
			'home'           => 'https://example.org',
			'input'          => [ 'url' => 'http://example.org/page' ],
			'existing_items' => [ $page_row( 'https://example.org/page' ) ],
		],
		'expected' => [
			'is_error'   => false,
			'success'    => true,
			'status'     => 'running',
			'error'      => '',
			'hook_fired' => false,
		],
	],

	'testShouldFindHttpsRowWhenUrlIsHttpsOnHttpsHome' => [
		'config'   => [
			'has_permission' => true,
			'home'           => 'https://example.org',
			'input'          => [ 'url' => 'https://example.org/page' ],
			'existing_items' => [ $page_row( 'https://example.org/page' ) ],
		],
		'expected' => [
			'is_error'   => false,
			'success'    => true,
			'status'     => 'running',
			'error'      => '',
			'hook_fired' => false,
		],
	],

	'testShouldFindHttpRowWhenUrlIsHttpOnHttpHome' => [
		'config'   => [
			'has_permission' => true,
			'home'           => 'http://example.org',
			'input'          => [ 'url' => 'http://example.org/page' ],
			'existing_items' => [ $page_row( 'http://example.org/page' ) ],
		],
		'expected' => [
			'is_error'   => false,
			'success'    => true,
			'status'     => 'running',
			'error'      => '',
			'hook_fired' => false,
		],
	],

	'testShouldLeaveOtherHostSchemeUntouchedOnHttpsHome' => [
		'config'   => [
			'has_permission' => true,
			'home'           => 'https://example.org',
			'input'          => [ 'url' => 'http://other.test/page' ],
			'existing_items' => [ $page_row( 'https://other.test/page' ) ],
		],
		'expected' => [
			'is_error'   => false,
			'success'    => false,
			'status'     => 'not_found',
			'error'      => 'URL is not tracked by Rocket Insights.',
			'hook_fired' => false,
		],
	],
];
