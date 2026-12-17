<?php

$css       = str_repeat( 'a{color:red}', 20 );
$small_css = 'a{}';
$page      = 'http://example.org/page/';
$row_url   = 'http://example.org/page';
$key       = $row_url . '|0';

$success = [
	'outcome'     => 'success',
	'code'        => 200,
	'job_details' => [
		'code'     => 200,
		'status'   => 'completed',
		'message'  => 'Treeshaked successfully!',
		'contents' => [
			'success'         => true,
			'shakedCSS'       => $css,
			'shakedCSS_size'  => strlen( $css ),
			'orginalCSS_size' => 900,
		],
	],
];

$too_small = [
	'outcome'     => 'success',
	'code'        => 200,
	'job_details' => [
		'code'     => 200,
		'status'   => 'completed',
		'message'  => 'Treeshaked successfully!',
		'contents' => [
			'success'         => true,
			'shakedCSS'       => $small_css,
			'shakedCSS_size'  => strlen( $small_css ),
			'orginalCSS_size' => 900,
		],
	],
];

$no_css = [
	'outcome'     => 'no_css',
	'code'        => 200,
	'job_details' => [
		'code'    => 200,
		'status'  => 'completed',
		'message' => '',
	],
];

$saas_failed = static function ( $code ) {
	return [
		'outcome'     => 'saas_failed',
		'code'        => $code,
		'message'     => 'Page returned 404 <script>raw SaaS text</script>',
		'job_details' => [
			'code'    => $code,
			'status'  => 'failed',
			'message' => 'Page returned 404 <script>raw SaaS text</script>',
		],
	];
};

$row = static function ( $status, $job_id = '', $hash = '' ) use ( $row_url ) {
	return [
		'url'    => $row_url,
		'status' => $status,
		'job_id' => $job_id,
		'hash'   => $hash,
	];
};

$applied = [
	'url'    => $page,
	'status' => 'applied',
	'reason' => '',
];

$failed_500 = [
	'url'    => $page,
	'status' => 'failed',
	'reason' => 'saas_error',
	'code'   => 500,
];

$failed_no_css = [
	'url'    => $page,
	'status' => 'failed',
	'reason' => 'no_css',
	'code'   => 200,
];

$failed_408 = [
	'url'    => $page,
	'status' => 'failed',
	'reason' => 'saas_error',
	'code'   => 408,
];

$request = [ $row_url, false, 30 ];

$five = [
	$page,
	'http://example.org/second/',
	'http://example.org/third/',
	'http://example.org/fourth/',
	'http://example.org/fifth/',
];

$halted_page = static function ( $url, $reason, $code = 0 ) {
	$expected = [
		'url'    => $url,
		'status' => 'failed',
		'reason' => $reason,
	];

	if ( $code > 0 ) {
		$expected['code'] = $code;
	}

	return $expected;
};

return [
	'testShouldFailEveryPageWhenTheKillSwitchIsOff' => [
		'config'   => [
			'enabled' => false,
			'input'   => [ 'urls' => [ $page, 'http://example.org/' ] ],
		],
		'expected' => [
			'pages' => [
				[ 'url' => $page, 'status' => 'failed', 'reason' => 'disabled_by_filter' ],
				[ 'url' => 'http://example.org/', 'status' => 'failed', 'reason' => 'disabled_by_filter' ],
			],
			'hooks' => 0,
		],
	],
	'testShouldFailWhenRucssIsDisabled' => [
		'config'   => [
			'rucss_allowed' => false,
			'input'         => [ 'urls' => [ $page ] ],
		],
		'expected' => [
			'pages' => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'rucss_disabled' ] ],
			'hooks' => 0,
		],
	],
	'testShouldFailWithoutCallingWhenPaused' => [
		'config'   => [
			'paused' => true,
			'input'  => [ 'urls' => [ $page ] ],
		],
		'expected' => [
			'pages' => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'paused' ] ],
			'hooks' => 0,
		],
	],
	'testShouldRefuseBadUrlsAndStillProcessTheOthers' => [
		'config'   => [
			'input'     => [
				'urls' => [
					'not a url',
					'ftp://example.org/page/',
					'https://other.org/page/',
					'http://example.org/wp-admin/options.php',
					'http://example.org/page/?a=1',
				],
			],
			'responses' => [],
		],
		'expected' => [
			'pages' => [
				[ 'url' => 'not a url', 'status' => 'failed', 'reason' => 'invalid_url' ],
				[ 'url' => 'ftp://example.org/page/', 'status' => 'failed', 'reason' => 'invalid_url' ],
				[ 'url' => 'https://other.org/page/', 'status' => 'failed', 'reason' => 'foreign_host' ],
				[ 'url' => 'http://example.org/wp-admin/options.php', 'status' => 'failed', 'reason' => 'invalid_url' ],
				[ 'url' => 'http://example.org/page/?a=1', 'status' => 'failed', 'reason' => 'invalid_url' ],
			],
			'hooks' => 0,
		],
	],
	'testShouldRefuseDotSegmentsAndNonPagePaths' => [
		'config'   => [
			'input'     => [
				'urls' => [
					'http://example.org/a/../wp-admin/',
					'http://example.org/a/%2E%2e/wp-admin/',
					'http://example.org/wp-login.php',
					'http://example.org/wp-json/wp/v2/posts',
					'http://example.org/xmlrpc.php',
				],
			],
			'responses' => [],
		],
		'expected' => [
			'pages' => [
				[ 'url' => 'http://example.org/a/../wp-admin/', 'status' => 'failed', 'reason' => 'invalid_url' ],
				[ 'url' => 'http://example.org/a/%2E%2e/wp-admin/', 'status' => 'failed', 'reason' => 'invalid_url' ],
				[ 'url' => 'http://example.org/wp-login.php', 'status' => 'failed', 'reason' => 'invalid_url' ],
				[ 'url' => 'http://example.org/wp-json/wp/v2/posts', 'status' => 'failed', 'reason' => 'invalid_url' ],
				[ 'url' => 'http://example.org/xmlrpc.php', 'status' => 'failed', 'reason' => 'invalid_url' ],
			],
			'rows'  => [],
			'hooks' => 0,
		],
	],
	'testShouldRefuseUrlsBeyondTheFifth' => [
		'config'   => [
			'rows'  => [ $row( 'completed', '', 'abc' ) ],
			'files' => [ 'abc' => $css ],
			'input' => [ 'urls' => [ $page, $page, $page, $page, $page, $page ] ],
		],
		'expected' => [
			'pages' => [
				$applied,
				$applied,
				$applied,
				$applied,
				$applied,
				[ 'url' => $page, 'status' => 'failed', 'reason' => 'invalid_url' ],
			],
			'rows'  => [ $key => 'completed' ],
			'hooks' => 0,
		],
	],
	'testShouldRefuseAFragmentAndBuildTheNextPage' => [
		'config'   => [
			'input'     => [ 'urls' => [ 'http://example.org/page/#top', $page ] ],
			'responses' => [ $success ],
		],
		'expected' => [
			'pages'    => [
				[ 'url' => 'http://example.org/page/#top', 'status' => 'failed', 'reason' => 'invalid_url' ],
				$applied,
			],
			'requests' => [ $request ],
			'rows'     => [ $key => 'completed' ],
			'hooks'    => 1,
		],
	],
	'testShouldRefuseMobileWithoutTheMobileCache' => [
		'config'   => [
			'options' => [
				'cache_mobile'            => 1,
				'do_caching_mobile_files' => 0,
			],
			'input'   => [
				'urls'   => [ $page ],
				'mobile' => true,
			],
		],
		'expected' => [
			'pages' => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'mobile_cache_disabled' ] ],
			'hooks' => 0,
		],
	],
	'testShouldBuildMobileWithTheMobileCache' => [
		'config'   => [
			'options'   => [
				'cache_mobile'            => 1,
				'do_caching_mobile_files' => 1,
			],
			'input'     => [
				'urls'   => [ $page ],
				'mobile' => true,
			],
			'responses' => [ $success ],
		],
		'expected' => [
			'pages'         => [ $applied ],
			'requests'      => [ [ $row_url, true, 30 ] ],
			'rows'          => [ $row_url . '|1' => 'completed' ],
			'manager_calls' => [
				[ 'create_new_job', $row_url, true, [ 'status' => 'in-progress' ] ],
				[ 'validate_and_fail', $row_url, 'rucss' ],
				[ 'process', $row_url, 'rucss' ],
			],
			'hooks'         => 1,
		],
	],
	'testShouldAcceptOnlyTheHomeWithPlainPermalinks' => [
		'config'   => [
			'using_permalinks' => false,
			'input'            => [ 'urls' => [ $page, 'http://example.org/' ] ],
			'responses'        => [ $success ],
		],
		'expected' => [
			'pages'    => [
				[ 'url' => $page, 'status' => 'failed', 'reason' => 'plain_permalinks' ],
				[ 'url' => 'http://example.org/', 'status' => 'applied', 'reason' => '' ],
			],
			'requests' => [ [ 'http://example.org', false, 30 ] ],
			'rows'     => [ 'http://example.org|0' => 'completed' ],
			'hooks'    => 1,
		],
	],
	'testShouldFailAnExcludedPost' => [
		'config'   => [
			'post_id'  => 12,
			'excluded' => '1',
			'input'    => [ 'urls' => [ $page ] ],
		],
		'expected' => [
			'pages' => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'excluded' ] ],
			'hooks' => 0,
		],
	],
	'testShouldFailTheWooCommerceCartPage' => [
		'config'   => [
			'post_id'  => 20,
			'wc_pages' => [ 'cart' => 20, 'checkout' => 21 ],
			'input'    => [ 'urls' => [ $page ] ],
		],
		'expected' => [
			'pages' => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'excluded' ] ],
			'hooks' => 0,
		],
	],
	'testShouldFailTheWooCommerceCheckoutPage' => [
		'config'   => [
			'post_id'  => 21,
			'wc_pages' => [ 'cart' => 20, 'checkout' => 21 ],
			'input'    => [ 'urls' => [ $page ] ],
		],
		'expected' => [
			'pages' => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'excluded' ] ],
			'hooks' => 0,
		],
	],
	'testShouldApplyWithoutCallingWhenTheRowIsCompletedWithItsFile' => [
		'config'   => [
			'rows'  => [ $row( 'completed', '', 'abc' ) ],
			'files' => [ 'abc' => $css ],
			'input' => [ 'urls' => [ $page ] ],
		],
		'expected' => [
			'pages'         => [ $applied ],
			'rows'          => [ $key => 'completed' ],
			'manager_calls' => [],
			'hooks'         => 0,
		],
	],
	'testShouldRebuildACompletedRowWithoutItsFile' => [
		'config'   => [
			'rows'      => [ $row( 'completed', '', 'gone' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $success ],
		],
		'expected' => [
			'pages'         => [ $applied ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'completed' ],
			'manager_calls' => [
				[ 'validate_and_fail', $row_url, 'rucss' ],
				[ 'process', $row_url, 'rucss' ],
			],
			'hooks'         => 1,
		],
	],
	'testShouldUseTheRemainingBudgetAsTimeoutWithMaxExecutionTime30' => [
		'config'   => [
			'max_execution_time' => 30,
			'input'              => [ 'urls' => [ $page ] ],
			'responses'          => [ $success ],
		],
		'expected' => [
			'pages'     => [ $applied ],
			'requests'  => [ [ $row_url, false, 22 ] ],
			'rows'      => [ $key => 'completed' ],
			'budget_ms' => 30000,
			'hooks'     => 1,
		],
	],
	'testShouldClampTheFilteredBudgetToTheMaximum' => [
		'config'   => [
			'budget_filter'      => 100,
			'max_execution_time' => 0,
			'input'              => [ 'urls' => [ $page ] ],
			'responses'          => [ $success ],
		],
		'expected' => [
			'pages'     => [ $applied ],
			'requests'  => [ [ $row_url, false, 47 ] ],
			'rows'      => [ $key => 'completed' ],
			'budget_ms' => 55000,
			'hooks'     => 1,
		],
	],
	'testShouldClampTheFilteredBudgetToTheMinimum' => [
		'config'   => [
			'budget_filter' => 5,
			'input'         => [ 'urls' => [ $page ] ],
			'responses'     => [ $success ],
		],
		'expected' => [
			'pages'     => [ $applied ],
			'requests'  => [ [ $row_url, false, 13 ] ],
			'rows'      => [ $key => 'completed' ],
			'budget_ms' => 21000,
			'hooks'     => 1,
		],
	],
	'testShouldAnswerBudgetTooSmallOnlyForPagesNeedingACall' => [
		'config'   => [
			'max_execution_time' => 15,
			'rows'               => [ $row( 'completed', '', 'abc' ) ],
			'files'              => [ 'abc' => $css ],
			'input'              => [ 'urls' => [ $page, 'http://example.org/second/', 'not a url', 'https://other.org/page/', 'http://example.org/second' ] ],
			'responses'          => [],
		],
		'expected' => [
			'pages'         => [
				$applied,
				[ 'url' => 'http://example.org/second/', 'status' => 'pending', 'reason' => 'budget_too_small' ],
				[ 'url' => 'not a url', 'status' => 'failed', 'reason' => 'invalid_url' ],
				[ 'url' => 'https://other.org/page/', 'status' => 'failed', 'reason' => 'foreign_host' ],
				[ 'url' => 'http://example.org/second', 'status' => 'pending', 'reason' => 'budget_too_small' ],
			],
			'rows'          => [ $key => 'completed' ],
			'manager_calls' => [],
			'managers'      => 2,
			'budget_ms'     => 15000,
			'hooks'         => 0,
		],
	],
	'testShouldAnswerBudgetTooSmallForACompletedRowWithoutItsFile' => [
		'config'   => [
			'max_execution_time' => 15,
			'rows'               => [ $row( 'completed', '', 'gone' ) ],
			'input'              => [ 'urls' => [ $page ] ],
			'responses'          => [],
		],
		'expected' => [
			'pages'         => [ [ 'url' => $page, 'status' => 'pending', 'reason' => 'budget_too_small' ] ],
			'rows'          => [ $key => 'completed' ],
			'manager_calls' => [],
			'budget_ms'     => 15000,
			'hooks'         => 0,
		],
	],
	'testShouldPreferPausedOverBudgetTooSmall' => [
		'config'   => [
			'max_execution_time' => 15,
			'paused'             => true,
			'input'              => [ 'urls' => [ $page ] ],
		],
		'expected' => [
			'pages'     => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'paused' ] ],
			'budget_ms' => 15000,
			'hooks'     => 0,
		],
	],
	'testShouldPreferRucssDisabledOverBudgetTooSmall' => [
		'config'   => [
			'max_execution_time' => 15,
			'rucss_allowed'      => false,
			'input'              => [ 'urls' => [ $page ] ],
		],
		'expected' => [
			'pages'     => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'rucss_disabled' ] ],
			'budget_ms' => 15000,
			'hooks'     => 0,
		],
	],
	'testShouldPreferExcludedOverBudgetTooSmall' => [
		'config'   => [
			'max_execution_time' => 15,
			'post_id'            => 12,
			'excluded'           => '1',
			'input'              => [ 'urls' => [ $page ] ],
		],
		'expected' => [
			'pages'     => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'excluded' ] ],
			'budget_ms' => 15000,
			'hooks'     => 0,
		],
	],
	'testShouldPreferMobileCacheDisabledOverBudgetTooSmall' => [
		'config'   => [
			'max_execution_time' => 15,
			'input'              => [
				'urls'   => [ $page ],
				'mobile' => true,
			],
		],
		'expected' => [
			'pages'     => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'mobile_cache_disabled' ] ],
			'budget_ms' => 15000,
			'hooks'     => 0,
		],
	],
	'testShouldPreferPlainPermalinksOverBudgetTooSmall' => [
		'config'   => [
			'max_execution_time' => 15,
			'using_permalinks'   => false,
			'input'              => [ 'urls' => [ $page, 'http://example.org/' ] ],
		],
		'expected' => [
			'pages'     => [
				[ 'url' => $page, 'status' => 'failed', 'reason' => 'plain_permalinks' ],
				[ 'url' => 'http://example.org/', 'status' => 'pending', 'reason' => 'budget_too_small' ],
			],
			'budget_ms' => 15000,
			'hooks'     => 0,
		],
	],
	'testShouldAnswerBudgetTooSmallWithA20SecondsLimit' => [
		'config'   => [
			'max_execution_time' => 20,
			'input'              => [ 'urls' => [ $page ] ],
			'responses'          => [],
		],
		'expected' => [
			'pages'     => [ [ 'url' => $page, 'status' => 'pending', 'reason' => 'budget_too_small' ] ],
			'budget_ms' => 20000,
			'hooks'     => 0,
		],
	],
	'testShouldAnswerBudgetTooSmallWithA19SecondsLimit' => [
		'config'   => [
			'max_execution_time' => 19,
			'input'              => [ 'urls' => [ $page ] ],
			'responses'          => [],
		],
		'expected' => [
			'pages'     => [ [ 'url' => $page, 'status' => 'pending', 'reason' => 'budget_too_small' ] ],
			'budget_ms' => 19000,
			'hooks'     => 0,
		],
	],
	'testShouldStillBuildWithA21SecondsLimitAfterSomeMilliseconds' => [
		'config'   => [
			'max_execution_time' => 21,
			'tick'               => 0.005,
			'input'              => [ 'urls' => [ $page ] ],
			'responses'          => [ $success ],
		],
		'expected' => [
			'pages'     => [ $applied ],
			'requests'  => [ [ $row_url, false, 12 ] ],
			'rows'      => [ $key => 'completed' ],
			'budget_ms' => 21000,
			'hooks'     => 1,
		],
	],
	'testShouldStillBuildWithA21SecondsLimitAfterHalfASecond' => [
		'config'   => [
			'max_execution_time' => 21,
			'tick'               => 0.25,
			'input'              => [ 'urls' => [ $page ] ],
			'responses'          => [ $success ],
		],
		'expected' => [
			'pages'     => [ $applied ],
			'requests'  => [ [ $row_url, false, 12 ] ],
			'rows'      => [ $key => 'completed' ],
			'budget_ms' => 21000,
			'hooks'     => 1,
		],
	],
	'testShouldNotAttemptWithA21SecondsLimitAfterMoreThanASecond' => [
		'config'   => [
			'max_execution_time' => 21,
			'tick'               => 0.75,
			'input'              => [ 'urls' => [ $page ] ],
			'responses'          => [],
		],
		'expected' => [
			'pages'     => [ [ 'url' => $page, 'status' => 'pending', 'reason' => 'not_attempted' ] ],
			'budget_ms' => 21000,
			'hooks'     => 0,
		],
	],
	'testShouldPreferTheKillSwitchOverBudgetTooSmall' => [
		'config'   => [
			'enabled'            => false,
			'max_execution_time' => 15,
			'input'              => [ 'urls' => [ $page ] ],
		],
		'expected' => [
			'pages'     => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'disabled_by_filter' ] ],
			'budget_ms' => 15000,
			'hooks'     => 0,
		],
	],
	'testShouldBuildADuplicatePageOnce' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page, 'HTTP://EXAMPLE.ORG/page', 'http://example.org/second/', 'http://example.org//page/' ] ],
			'responses' => [ $success, $success ],
		],
		'expected' => [
			'pages'    => [
				$applied,
				[ 'url' => 'HTTP://EXAMPLE.ORG/page', 'status' => 'applied', 'reason' => '' ],
				[ 'url' => 'http://example.org/second/', 'status' => 'applied', 'reason' => '' ],
				[ 'url' => 'http://example.org//page/', 'status' => 'applied', 'reason' => '' ],
			],
			'requests' => [ $request, [ 'http://example.org/second', false, 25 ] ],
			'rows'     => [
				$key                          => 'completed',
				'http://example.org/second|0' => 'completed',
			],
			'managers' => 2,
			'hooks'    => 2,
		],
	],
	'testShouldGiveADuplicateTheFailureOfTheFirst' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page, $page ] ],
			'responses' => [ $saas_failed( 500 ) ],
		],
		'expected' => [
			'pages'         => [ $failed_500, $failed_500 ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'failed' ],
			'manager_calls' => [
				[ 'create_new_job', $row_url, false, [] ],
				[ 'validate_and_fail', $row_url, 'rucss' ],
			],
			'managers'      => 1,
			'hooks'         => 0,
		],
	],
	'testShouldGiveADuplicateThePendingOfTheFirst' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page, $page ] ],
			'responses' => [ [ 'outcome' => 'timeout', 'duration' => 30 ] ],
		],
		'expected' => [
			'pages'    => [
				[ 'url' => $page, 'status' => 'pending', 'reason' => 'timeout' ],
				[ 'url' => $page, 'status' => 'pending', 'reason' => 'timeout' ],
			],
			'requests' => [ $request ],
			'rows'     => [],
			'managers' => 1,
			'hooks'    => 0,
		],
	],
	'testShouldNotAttemptPagesOnceLessThan12SecondsRemain' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page, 'http://example.org/second/', 'http://example.org/third/' ] ],
			'responses' => [ array_merge( $success, [ 'duration' => 19 ] ) ],
		],
		'expected' => [
			'pages'    => [
				$applied,
				[ 'url' => 'http://example.org/second/', 'status' => 'pending', 'reason' => 'not_attempted' ],
				[ 'url' => 'http://example.org/third/', 'status' => 'pending', 'reason' => 'not_attempted' ],
			],
			'requests' => [ $request ],
			'rows'     => [ $key => 'completed' ],
			'hooks'    => 1,
		],
	],
	'testShouldGiveTheNextPageTheRemainingBudget' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page, 'http://example.org/second/' ] ],
			'responses' => [ array_merge( $success, [ 'duration' => 6 ] ), $success ],
		],
		'expected' => [
			'pages'    => [
				$applied,
				[ 'url' => 'http://example.org/second/', 'status' => 'applied', 'reason' => '' ],
			],
			'requests' => [ $request, [ 'http://example.org/second', false, 24 ] ],
			'rows'     => [
				$key                           => 'completed',
				'http://example.org/second|0' => 'completed',
			],
			'managers' => 2,
			'hooks'    => 2,
		],
	],
	'testShouldLeaveRowsUntouchedOnTimeout' => [
		'config'   => [
			'rows'      => [ $row( 'to-submit' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ [ 'outcome' => 'timeout', 'duration' => 30 ] ],
		],
		'expected' => [
			'pages'         => [ [ 'url' => $page, 'status' => 'pending', 'reason' => 'timeout' ] ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'to-submit' ],
			'manager_calls' => [],
			'hooks'         => 0,
		],
	],
	'testShouldCreateNoRowOnTimeout' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ [ 'outcome' => 'timeout', 'duration' => 30 ] ],
		],
		'expected' => [
			'pages'    => [ [ 'url' => $page, 'status' => 'pending', 'reason' => 'timeout' ] ],
			'requests' => [ $request ],
			'rows'     => [],
			'hooks'    => 0,
		],
	],
	'testShouldLeaveRowsUntouchedOnTransportError' => [
		'config'   => [
			'rows'      => [ $row( 'to-submit' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ [ 'outcome' => 'transport_error' ] ],
		],
		'expected' => [
			'pages'    => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'saas_error' ] ],
			'requests' => [ $request ],
			'rows'     => [ $key => 'to-submit' ],
			'hooks'    => 0,
		],
	],
	'testShouldLeaveRowsUntouchedOnUnknownAnswer' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ [ 'outcome' => 'unknown', 'code' => 502 ] ],
		],
		'expected' => [
			'pages'    => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'saas_error', 'code' => 502 ] ],
			'requests' => [ $request ],
			'rows'     => [],
			'hooks'    => 0,
		],
	],
	'testShouldLeaveRowsUntouchedOnNoLicence' => [
		'config'   => [
			'rows'      => [ $row( 'to-submit' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ [ 'outcome' => 'no_licence', 'code' => 401 ] ],
		],
		'expected' => [
			'pages'    => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'no_licence', 'code' => 401 ] ],
			'requests' => [ $request ],
			'rows'     => [ $key => 'to-submit' ],
			'hooks'    => 0,
		],
	],
	'testShouldLeaveRowsUntouchedWhenTheSaasPauses' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ [ 'outcome' => 'paused', 'code' => 200 ] ],
		],
		'expected' => [
			'pages'    => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'paused' ] ],
			'requests' => [ $request ],
			'rows'     => [],
			'hooks'    => 0,
		],
	],
	'testShouldCreateAFailedRowWithoutCss' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $no_css ],
		],
		'expected' => [
			'pages'         => [ $failed_no_css ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'failed' ],
			'manager_calls' => [
				[ 'create_new_job', $row_url, false, [] ],
				[ 'validate_and_fail', $row_url, 'rucss' ],
			],
			'hooks'         => 0,
		],
	],
	'testShouldFailAToSubmitRowWithoutCss' => [
		'config'   => [
			'rows'      => [ $row( 'to-submit' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $no_css ],
		],
		'expected' => [
			'pages'         => [ $failed_no_css ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'failed' ],
			'manager_calls' => [ [ 'validate_and_fail', $row_url, 'rucss' ] ],
			'hooks'         => 0,
		],
	],
	'testShouldLeaveAPendingRowWithoutCss' => [
		'config'   => [
			'rows'      => [ $row( 'pending', 'job-42' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $no_css ],
		],
		'expected' => [
			'pages'         => [ $failed_no_css ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'pending job-42' ],
			'manager_calls' => [],
			'hooks'         => 0,
		],
	],
	'testShouldLeaveACompletedRowWithoutCss' => [
		'config'   => [
			'rows'      => [ $row( 'completed', '', 'gone' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $no_css ],
		],
		'expected' => [
			'pages'         => [ $failed_no_css ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'completed' ],
			'manager_calls' => [],
			'hooks'         => 0,
		],
	],
	'testShouldCreateAFailedRowOnCode500WithoutRow' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $saas_failed( 500 ) ],
		],
		'expected' => [
			'pages'         => [ $failed_500 ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'failed' ],
			'manager_calls' => [
				[ 'create_new_job', $row_url, false, [] ],
				[ 'validate_and_fail', $row_url, 'rucss' ],
			],
			'hooks'         => 0,
		],
	],
	'testShouldFailAToSubmitRowOnCode500' => [
		'config'   => [
			'rows'      => [ $row( 'to-submit' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $saas_failed( 500 ) ],
		],
		'expected' => [
			'pages'         => [ $failed_500 ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'failed' ],
			'manager_calls' => [ [ 'validate_and_fail', $row_url, 'rucss' ] ],
			'hooks'         => 0,
		],
	],
	'testShouldLeaveAPendingRowOnCode500' => [
		'config'   => [
			'rows'      => [ $row( 'pending', 'job-42' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $saas_failed( 500 ) ],
		],
		'expected' => [
			'pages'         => [ $failed_500 ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'pending job-42' ],
			'manager_calls' => [],
			'hooks'         => 0,
		],
	],
	'testShouldLeaveAnInProgressRowOnCode500' => [
		'config'   => [
			'rows'      => [ $row( 'in-progress', 'job-43' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $saas_failed( 500 ) ],
		],
		'expected' => [
			'pages'         => [ $failed_500 ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'in-progress job-43' ],
			'manager_calls' => [],
			'hooks'         => 0,
		],
	],
	'testShouldLeaveACompletedRowOnCode500' => [
		'config'   => [
			'rows'      => [ $row( 'completed', '', 'gone' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $saas_failed( 500 ) ],
		],
		'expected' => [
			'pages'         => [ $failed_500 ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'completed' ],
			'manager_calls' => [],
			'hooks'         => 0,
		],
	],
	'testShouldLeaveAFailedRowOnCode500' => [
		'config'   => [
			'rows'      => [ $row( 'failed' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $saas_failed( 500 ) ],
		],
		'expected' => [
			'pages'         => [ $failed_500 ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'failed' ],
			'manager_calls' => [],
			'hooks'         => 0,
		],
	],
	'testShouldCreateNoRowOnCode408' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $saas_failed( 408 ) ],
		],
		'expected' => [
			'pages'         => [ $failed_408 ],
			'requests'      => [ $request ],
			'rows'          => [],
			'manager_calls' => [],
			'hooks'         => 0,
		],
	],
	'testShouldLeaveAToSubmitRowOnCode408' => [
		'config'   => [
			'rows'      => [ $row( 'to-submit' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $saas_failed( 408 ) ],
		],
		'expected' => [
			'pages'         => [ $failed_408 ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'to-submit' ],
			'manager_calls' => [],
			'hooks'         => 0,
		],
	],
	'testShouldCreateAFailedRowOnCode404WithoutRow' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $saas_failed( 404 ) ],
		],
		'expected' => [
			'pages'         => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'saas_error', 'code' => 404 ] ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'failed' ],
			'manager_calls' => [
				[ 'create_new_job', $row_url, false, [] ],
				[ 'validate_and_fail', $row_url, 'rucss' ],
			],
			'hooks'         => 0,
		],
	],
	'testShouldCreateAFailedRowOnCode401WithoutRow' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $saas_failed( 401 ) ],
		],
		'expected' => [
			'pages'         => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'saas_error', 'code' => 401 ] ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'failed' ],
			'manager_calls' => [
				[ 'create_new_job', $row_url, false, [] ],
				[ 'validate_and_fail', $row_url, 'rucss' ],
			],
			'hooks'         => 0,
		],
	],
	'testShouldFailAToSubmitRowOnCode401' => [
		'config'   => [
			'rows'      => [ $row( 'to-submit' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $saas_failed( 401 ) ],
		],
		'expected' => [
			'pages'         => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'saas_error', 'code' => 401 ] ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'failed' ],
			'manager_calls' => [ [ 'validate_and_fail', $row_url, 'rucss' ] ],
			'hooks'         => 0,
		],
	],
	'testShouldLeaveAToSubmitRowOnCode403' => [
		'config'   => [
			'rows'      => [ $row( 'to-submit' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $saas_failed( 403 ) ],
		],
		'expected' => [
			'pages'         => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'saas_error', 'code' => 403 ] ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'to-submit' ],
			'manager_calls' => [],
			'hooks'         => 0,
		],
	],
	'testShouldLeaveTheToSubmitRowOfARaceWinnerOnCode500' => [
		'config'   => [
			'race_winner' => [ 'status' => 'to-submit' ],
			'input'       => [ 'urls' => [ $page ] ],
			'responses'   => [ $saas_failed( 500 ) ],
		],
		'expected' => [
			'pages'         => [ $failed_500 ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'to-submit' ],
			'manager_calls' => [ [ 'create_new_job', $row_url, false, [] ] ],
			'hooks'         => 0,
		],
	],
	'testShouldLeaveThePendingRowOfARaceWinnerWithoutCss' => [
		'config'   => [
			'race_winner' => [
				'status' => 'pending',
				'job_id' => 'job-9',
			],
			'input'       => [ 'urls' => [ $page ] ],
			'responses'   => [ $no_css ],
		],
		'expected' => [
			'pages'         => [ $failed_no_css ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'pending job-9' ],
			'manager_calls' => [ [ 'create_new_job', $row_url, false, [] ] ],
			'hooks'         => 0,
		],
	],
	'testShouldCompleteTheRowOfARaceWinnerOnSuccess' => [
		'config'   => [
			'race_winner' => [
				'status' => 'pending',
				'job_id' => 'job-9',
			],
			'input'       => [ 'urls' => [ $page ] ],
			'responses'   => [ $success ],
		],
		'expected' => [
			'pages'         => [ $applied ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'completed job-9' ],
			'manager_calls' => [
				[ 'create_new_job', $row_url, false, [ 'status' => 'in-progress' ] ],
				[ 'validate_and_fail', $row_url, 'rucss' ],
				[ 'process', $row_url, 'rucss' ],
			],
			'hooks'         => 1,
		],
	],
	'testShouldCreateAnInProgressRowAndCompleteItOnSuccess' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $success ],
		],
		'expected' => [
			'pages'         => [ $applied ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'completed' ],
			'manager_calls' => [
				[ 'create_new_job', $row_url, false, [ 'status' => 'in-progress' ] ],
				[ 'validate_and_fail', $row_url, 'rucss' ],
				[ 'process', $row_url, 'rucss' ],
			],
			'managers'      => 1,
			'hooks'         => 1,
		],
	],
	'testShouldKeepTheJobIdOfAPendingRowOnSuccess' => [
		'config'   => [
			'rows'      => [ $row( 'pending', 'job-42' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $success ],
		],
		'expected' => [
			'pages'         => [ $applied ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'completed job-42' ],
			'manager_calls' => [
				[ 'validate_and_fail', $row_url, 'rucss' ],
				[ 'process', $row_url, 'rucss' ],
			],
			'hooks'         => 1,
		],
	],
	'testShouldReportWriteFailed' => [
		'config'   => [
			'write_fails' => true,
			'input'       => [ 'urls' => [ $page ] ],
			'responses'   => [ $success ],
		],
		'expected' => [
			'pages'    => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'write_failed' ] ],
			'requests' => [ $request ],
			'rows'     => [ $key => 'failed' ],
			'hooks'    => 0,
		],
	],
	'testShouldFailANewRowWhenTheCssIsTooSmall' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $too_small ],
		],
		'expected' => [
			'pages'         => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'css_too_small' ] ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'failed' ],
			'manager_calls' => [
				[ 'create_new_job', $row_url, false, [] ],
				[ 'validate_and_fail', $row_url, 'rucss' ],
			],
			'hooks'         => 0,
		],
	],
	'testShouldNotFailALiveJobWhenTheCssIsTooSmall' => [
		'config'   => [
			'rows'      => [ $row( 'pending', 'job-42' ) ],
			'input'     => [ 'urls' => [ $page ] ],
			'responses' => [ $too_small ],
		],
		'expected' => [
			'pages'         => [ [ 'url' => $page, 'status' => 'failed', 'reason' => 'css_too_small' ] ],
			'requests'      => [ $request ],
			'rows'          => [ $key => 'pending job-42' ],
			'manager_calls' => [],
			'hooks'         => 0,
		],
	],
	'testShouldStillProcessTheSecondPageWhenTheFirstIsTooSmall' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page, 'http://example.org/second/' ] ],
			'responses' => [ $too_small, $success ],
		],
		'expected' => [
			'pages'    => [
				[ 'url' => $page, 'status' => 'failed', 'reason' => 'css_too_small' ],
				[ 'url' => 'http://example.org/second/', 'status' => 'applied', 'reason' => '' ],
			],
			'requests' => [ $request, [ 'http://example.org/second', false, 25 ] ],
			'rows'     => [
				$key                           => 'failed',
				'http://example.org/second|0' => 'completed',
			],
			'managers' => 2,
			'hooks'    => 1,
		],
	],
	'testShouldStopCallingTheSaasAfterAPausedAnswer' => [
		'config'   => [
			'input'     => [ 'urls' => $five ],
			'responses' => [ $success, [ 'outcome' => 'paused', 'code' => 200 ] ],
		],
		'expected' => [
			'pages'    => [
				[ 'url' => $five[0], 'status' => 'applied', 'reason' => '' ],
				$halted_page( $five[1], 'paused' ),
				$halted_page( $five[2], 'paused' ),
				$halted_page( $five[3], 'paused' ),
				$halted_page( $five[4], 'paused' ),
			],
			'requests' => [ $request, [ 'http://example.org/second', false, 25 ] ],
			'rows'     => [ $key => 'completed' ],
			'managers' => 5,
			'hooks'    => 1,
		],
	],
	'testShouldStopCallingTheSaasAfterANoLicenceAnswer' => [
		'config'   => [
			'input'     => [ 'urls' => $five ],
			'responses' => [ $success, [ 'outcome' => 'no_licence', 'code' => 401 ] ],
		],
		'expected' => [
			'pages'    => [
				[ 'url' => $five[0], 'status' => 'applied', 'reason' => '' ],
				$halted_page( $five[1], 'no_licence', 401 ),
				$halted_page( $five[2], 'no_licence', 401 ),
				$halted_page( $five[3], 'no_licence', 401 ),
				$halted_page( $five[4], 'no_licence', 401 ),
			],
			'requests' => [ $request, [ 'http://example.org/second', false, 25 ] ],
			'rows'     => [ $key => 'completed' ],
			'managers' => 5,
			'hooks'    => 1,
		],
	],
	'testShouldStillAnswerAnAppliedPageAfterAPausedAnswer' => [
		'config'   => [
			'rows'      => [
				[
					'url'    => 'http://example.org/third',
					'status' => 'completed',
					'job_id' => '',
					'hash'   => 'abc',
				],
			],
			'files'     => [ 'abc' => $css ],
			'input'     => [ 'urls' => [ $page, 'http://example.org/second/', 'http://example.org/third/', 'http://example.org/fourth/' ] ],
			'responses' => [ [ 'outcome' => 'paused', 'code' => 200 ] ],
		],
		'expected' => [
			'pages'    => [
				$halted_page( $page, 'paused' ),
				$halted_page( 'http://example.org/second/', 'paused' ),
				[ 'url' => 'http://example.org/third/', 'status' => 'applied', 'reason' => '' ],
				$halted_page( 'http://example.org/fourth/', 'paused' ),
			],
			'requests' => [ $request ],
			'rows'     => [ 'http://example.org/third|0' => 'completed' ],
			'hooks'    => 0,
		],
	],
	'testShouldKeepTheFirstAnswerOfADuplicateAfterAPausedAnswer' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page, 'http://example.org/second/', $page ] ],
			'responses' => [ $success, [ 'outcome' => 'no_licence', 'code' => 401 ] ],
		],
		'expected' => [
			'pages'    => [
				[ 'url' => $page, 'status' => 'applied', 'reason' => '' ],
				$halted_page( 'http://example.org/second/', 'no_licence', 401 ),
				[ 'url' => $page, 'status' => 'applied', 'reason' => '' ],
			],
			'requests' => [ $request, [ 'http://example.org/second', false, 25 ] ],
			'rows'     => [ $key => 'completed' ],
			'hooks'    => 1,
		],
	],
	'testShouldKeepCallingTheSaasAfterAnOrdinaryFailure' => [
		'config'   => [
			'input'     => [ 'urls' => [ $page, 'http://example.org/second/', 'http://example.org/third/' ] ],
			'responses' => [ [ 'outcome' => 'transport_error', 'code' => 0 ], $saas_failed( 500 ), $success ],
		],
		'expected' => [
			'pages'    => [
				[ 'url' => $page, 'status' => 'failed', 'reason' => 'saas_error' ],
				[ 'url' => 'http://example.org/second/', 'status' => 'failed', 'reason' => 'saas_error', 'code' => 500 ],
				[ 'url' => 'http://example.org/third/', 'status' => 'applied', 'reason' => '' ],
			],
			'requests' => [ $request, [ 'http://example.org/second', false, 25 ], [ 'http://example.org/third', false, 20 ] ],
			'rows'     => [
				'http://example.org/second|0' => 'failed',
				'http://example.org/third|0'  => 'completed',
			],
			'hooks'    => 1,
		],
	],
];
