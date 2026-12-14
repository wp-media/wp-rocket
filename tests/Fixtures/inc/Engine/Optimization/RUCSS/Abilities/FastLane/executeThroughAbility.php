<?php

$api = 'https://saas.wp-rocket.me/api/';

$css = '@font-face{font-family:Roboto;src:url(/fonts/roboto.woff2) format("woff2")}body{background-color:#f0f0f2;margin:0;padding:0;font-family:Roboto,-apple-system,system-ui,sans-serif}div{width:600px;margin:5em auto;padding:2em;background-color:#fdfdff;border-radius:.5em}';

$ready_css  = str_repeat( 'p{color:#123456}', 12 );
$ready_hash = md5( $ready_css );

$answer = static function ( $shaked_css ) {
	return [
		'response' => [ 'code' => 200, 'message' => 'OK' ],
		'body'     => json_encode(
			[
				'name'        => 'rucss_jobs',
				'returnvalue' => [
					'code'     => 200,
					'status'   => 'completed',
					'message'  => 'Treeshaked successfully!',
					'contents' => [
						'success'         => true,
						'shakedCSS'       => $shaked_css,
						'shakedCSS_size'  => strlen( $shaked_css ),
						'orginalCSS_size' => 2048,
					],
				],
			]
		),
	];
};

$failed = [
	'response' => [ 'code' => 200, 'message' => 'OK' ],
	'body'     => json_encode(
		[
			'returnvalue' => [
				'code'    => 500,
				'status'  => 'failed',
				'error'   => 'Page returned 404',
				'message' => 'Page returned 404',
			],
		]
	),
];

$sample = 'http://example.org/sample-page';

return [
	'vfs_dir'   => 'wp-content/cache/',
	'structure' => [
		'wp-content' => [
			'cache' => [
				'used-css' => [
					'1' => [
						$ready_hash[0] => [
							$ready_hash[1] => [
								$ready_hash[2] => [
									substr( $ready_hash, 3 ) . '.css.gz' => gzencode( $ready_css ),
								],
							],
						],
					],
				],
			],
		],
	],
	'parity'    => [
		'background' => $answer( $css ),
		'fast_lane'  => $answer( $css ),
	],
	'test_data' => [
		'testShouldApplyAReadyPage' => [
			'config'   => [
				'urls' => [ $sample . '/' ],
				'rows' => [],
				'http' => [ $api => $answer( $css ) ],
			],
			'expected' => [
				'pages'    => [ 'applied' ],
				'requests' => 1,
				'rows'     => [ $sample => [ 'status' => 'completed' ] ],
				'hooks'    => 1,
			],
		],
		'testShouldProcessTheSecondPageWhenTheFirstIsTooSmall' => [
			'config'   => [
				'urls' => [ 'http://example.org/small-page/', $sample . '/' ],
				'rows' => [],
				'http' => [ $api => [ $answer( 'a{}' ), $answer( $css ) ] ],
			],
			'expected' => [
				'pages'    => [ 'failed css_too_small', 'applied' ],
				'requests' => 2,
				'rows'     => [
					'http://example.org/small-page' => [
						'status'  => 'failed',
						'message' => 'shakedCSS size is less than 150',
					],
					$sample                         => [ 'status' => 'completed' ],
				],
				'hooks'    => 1,
			],
		],
		'testShouldNotCallForACompletedRowWithItsFile' => [
			'config'   => [
				'urls' => [ 'http://example.org/ready-page/' ],
				'rows' => [
					[
						'url'        => 'http://example.org/ready-page',
						'job_id'     => '',
						'queue_name' => '',
						'is_mobile'  => false,
						'status'     => 'completed',
						'hash'       => $ready_hash,
					],
				],
				'http' => [],
			],
			'expected' => [
				'pages'    => [ 'applied' ],
				'requests' => 0,
				'rows'     => [ 'http://example.org/ready-page' => [ 'status' => 'completed' ] ],
				'hooks'    => 0,
			],
		],
		'testShouldWriteAFailedRowForAMissingPage' => [
			'config'   => [
				'urls' => [ 'http://example.org/missing-page/' ],
				'rows' => [],
				'http' => [ $api => $failed ],
			],
			'expected' => [
				'pages'    => [ 'failed saas_error 500' ],
				'requests' => 1,
				'rows'     => [
					'http://example.org/missing-page' => [
						'status'  => 'failed',
						'message' => '500: Page returned 404',
					],
				],
				'hooks'    => 0,
			],
		],
		'testShouldKeepAPendingRowOnFailure' => [
			'config'   => [
				'urls' => [ $sample . '/' ],
				'rows' => [
					[
						'url'        => $sample,
						'job_id'     => 'job-77',
						'queue_name' => 'rucssJob_EU',
						'is_mobile'  => false,
						'status'     => 'pending',
					],
				],
				'http' => [ $api => $failed ],
			],
			'expected' => [
				'pages'    => [ 'failed saas_error 500' ],
				'requests' => 1,
				'rows'     => [ $sample => [ 'status' => 'pending' ] ],
				'hooks'    => 0,
			],
		],
		'testShouldLeaveRowsOnTimeout' => [
			'config'   => [
				'urls' => [ $sample . '/' ],
				'rows' => [],
				'http' => [ $api => new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out after 30001 milliseconds' ) ],
			],
			'expected' => [
				'pages'    => [ 'pending timeout' ],
				'requests' => 1,
				'rows'     => [ $sample => null ],
				'hooks'    => 0,
			],
		],
		'testShouldLeaveRowsAndOptionsOnNoLicence' => [
			'config'   => [
				'urls' => [ $sample . '/' ],
				'rows' => [],
				'http' => [
					$api => [
						'response' => [ 'code' => 401, 'message' => 'Unauthorized' ],
						'body'     => json_encode( [ 'code' => 401, 'message' => 'Unauthorized' ] ),
					],
				],
			],
			'expected' => [
				'pages'    => [ 'failed no_licence 401' ],
				'requests' => 1,
				'rows'     => [ $sample => null ],
				'hooks'    => 0,
			],
		],
		'testShouldFailTheRowOnAPageFetchCode401InTheReturnValue' => [
			'config'   => [
				'urls' => [ $sample . '/' ],
				'rows' => [],
				'http' => [
					$api => [
						'response' => [ 'code' => 200, 'message' => 'OK' ],
						'body'     => json_encode(
							[
								'returnvalue' => [
									'code'    => 401,
									'status'  => 'failed',
									'message' => 'Unauthorized',
								],
							]
						),
					],
				],
			],
			'expected' => [
				'pages'    => [ 'failed saas_error 401' ],
				'requests' => 1,
				'rows'     => [ $sample => [ 'status' => 'failed' ] ],
				'hooks'    => 0,
			],
		],
		'testShouldNotCallWhilePaused' => [
			'config'   => [
				'urls'   => [ $sample . '/' ],
				'rows'   => [],
				'paused' => true,
				'http'   => [],
			],
			'expected' => [
				'pages'    => [ 'failed paused' ],
				'requests' => 0,
				'rows'     => [ $sample => null ],
				'hooks'    => 0,
			],
		],
		'testShouldNotWriteThePauseOnFeatureDisabled' => [
			'config'   => [
				'urls' => [ $sample . '/' ],
				'rows' => [],
				'http' => [
					$api => [
						'headers'  => [ 'retry-after' => '600' ],
						'response' => [ 'code' => 200, 'message' => 'OK' ],
						'body'     => json_encode( [ 'code' => 403, 'error' => 'Feature Disabled' ] ),
					],
				],
			],
			'expected' => [
				'pages'    => [ 'failed paused' ],
				'requests' => 1,
				'rows'     => [ $sample => null ],
				'hooks'    => 0,
			],
		],
		'testShouldRefuseAnExcludedPost' => [
			'config'   => [
				'urls'          => [],
				'rows'          => [],
				'excluded_post' => true,
				'http'          => [],
			],
			'expected' => [
				'pages'    => [ 'failed excluded' ],
				'requests' => 0,
				'rows'     => [],
				'hooks'    => 0,
			],
		],
		'testShouldRefuseDotSegmentsAndNonPagePaths' => [
			'config'   => [
				'urls' => [ 'http://example.org/a/../wp-admin/', 'http://example.org/wp-login.php', 'http://example.org/wp-json/' ],
				'rows' => [],
				'http' => [],
			],
			'expected' => [
				'pages'    => [ 'failed invalid_url', 'failed invalid_url', 'failed invalid_url' ],
				'requests' => 0,
				'rows'     => [ 'http://example.org/wp-login.php' => null ],
				'hooks'    => 0,
			],
		],
		'testShouldWriteAFailedRowWithoutCss' => [
			'config'   => [
				'urls' => [ 'http://example.org/empty-page/' ],
				'rows' => [],
				'http' => [ $api => $answer( '' ) ],
			],
			'expected' => [
				'pages'    => [ 'failed no_css 200' ],
				'requests' => 1,
				'rows'     => [
					'http://example.org/empty-page' => [
						'status'  => 'failed',
						'message' => 'shakedCSS size is less than 150',
					],
				],
				'hooks'    => 0,
			],
		],
		'testShouldLeaveTheWinnerOfARaceOnFailure' => [
			'config'   => [
				'urls' => [ $sample . '/' ],
				'rows' => [],
				'race' => true,
				'http' => [ $api => $failed ],
			],
			'expected' => [
				'pages'    => [ 'failed saas_error 500' ],
				'requests' => 1,
				'rows'     => [ $sample => [ 'status' => 'to-submit' ] ],
				'hooks'    => 0,
			],
		],
		'testShouldBuildADuplicatePageOnce' => [
			'config'   => [
				'urls' => [ $sample . '/', $sample ],
				'rows' => [],
				'http' => [ $api => $answer( $css ) ],
			],
			'expected' => [
				'pages'    => [ 'applied', 'applied' ],
				'requests' => 1,
				'rows'     => [ $sample => [ 'status' => 'completed' ] ],
				'hooks'    => 1,
			],
		],
		'testShouldAnswerBudgetTooSmallOnlyForPagesNeedingACall' => [
			'config'   => [
				'max_execution_time' => 15,
				'urls'               => [ 'http://example.org/ready-page/', 'http://example.org/wp-login.php', 'https://other.org/page/', $sample . '/' ],
				'rows'               => [
					[
						'url'        => 'http://example.org/ready-page',
						'job_id'     => '',
						'queue_name' => '',
						'is_mobile'  => false,
						'status'     => 'completed',
						'hash'       => $ready_hash,
					],
				],
				'http'               => [],
			],
			'expected' => [
				'pages'     => [ 'applied', 'failed invalid_url', 'failed foreign_host', 'pending budget_too_small' ],
				'requests'  => 0,
				'budget_ms' => 15000,
				'rows'      => [
					'http://example.org/ready-page' => [ 'status' => 'completed' ],
					$sample                         => null,
				],
				'hooks'     => 0,
			],
		],
		'testShouldAnswerBudgetTooSmallWithA20SecondsLimit' => [
			'config'   => [
				'max_execution_time' => 20,
				'urls'               => [ $sample . '/' ],
				'rows'               => [],
				'http'               => [],
			],
			'expected' => [
				'pages'     => [ 'pending budget_too_small' ],
				'requests'  => 0,
				'budget_ms' => 20000,
				'rows'      => [ $sample => null ],
				'hooks'     => 0,
			],
		],
		'testShouldBuildWithA21SecondsLimit' => [
			'config'   => [
				'max_execution_time' => 21,
				'urls'               => [ $sample . '/' ],
				'rows'               => [],
				'http'               => [ $api => $answer( $css ) ],
			],
			'expected' => [
				'pages'     => [ 'applied' ],
				'requests'  => 1,
				'timeouts'  => [ 12, 13 ],
				'budget_ms' => 21000,
				'rows'      => [ $sample => [ 'status' => 'completed' ] ],
				'hooks'     => 1,
			],
		],
		'testShouldPreferPausedOverBudgetTooSmall' => [
			'config'   => [
				'max_execution_time' => 15,
				'urls'               => [ $sample . '/' ],
				'rows'               => [],
				'paused'             => true,
				'http'               => [],
			],
			'expected' => [
				'pages'     => [ 'failed paused' ],
				'requests'  => 0,
				'budget_ms' => 15000,
				'rows'      => [ $sample => null ],
				'hooks'     => 0,
			],
		],
		'testShouldPreferExcludedOverBudgetTooSmall' => [
			'config'   => [
				'max_execution_time' => 15,
				'urls'               => [],
				'rows'               => [],
				'excluded_post'      => true,
				'http'               => [],
			],
			'expected' => [
				'pages'     => [ 'failed excluded' ],
				'requests'  => 0,
				'budget_ms' => 15000,
				'rows'      => [],
				'hooks'     => 0,
			],
		],
		'testShouldKeepTheWinnerOfARaceAndCompleteIt' => [
			'config'   => [
				'urls' => [ $sample . '/' ],
				'rows' => [],
				'race' => true,
				'http' => [ $api => $answer( $css ) ],
			],
			'expected' => [
				'pages'    => [ 'applied' ],
				'requests' => 1,
				'rows'     => [ $sample => [ 'status' => 'completed' ] ],
				'hooks'    => 1,
			],
		],
	],
];
