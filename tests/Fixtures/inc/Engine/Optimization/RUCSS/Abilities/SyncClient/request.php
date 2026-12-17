<?php

$css = 'body{background-color:#f0f0f2;margin:0;padding:0;font-family:-apple-system,system-ui,BlinkMacSystemFont,"Segoe UI","Open Sans","Helvetica Neue",Helvetica,Arial,sans-serif}div{width:600px;margin:5em auto;padding:2em}';

$settings = [
	'consumer_email'             => 'test@example.org',
	'consumer_key'               => 'fake-key-0123456789abcdef',
	'remove_unused_css_safelist' => [ '.keep-me' ],
];

$credentials = [
	'wpr_email' => 'test@example.org',
	'wpr_key'   => 'fake-key-0123456789abcdef',
];

$request_config = [
	'rucss_safelist'    => [ '.keep-me' ],
	'skip_attr'         => [ 'data-skip' ],
	'optimization_list' => [ 'rucss' ],
];

$success_body = json_encode(
	[
		'returnvalue' => [
			'code'     => 200,
			'status'   => 'completed',
			'message'  => 'Treeshaked successfully!',
			'contents' => [
				'success'         => true,
				'shakedCSS'       => $css,
				'shakedCSS_size'  => strlen( $css ),
				'orginalCSS_size' => 650,
			],
		],
	]
);

$failed_body = json_encode(
	[
		'returnvalue' => [
			'code'    => 500,
			'status'  => 'failed',
			'error'   => 'Page returned 404 for fake-key-0123456789abcdef',
			'message' => 'Page returned 404',
		],
	]
);

return [
	'testShouldSendThePinnedBodyAndNormaliseSuccess' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 26,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => $success_body,
				'response' => [ 'code' => 200, 'message' => 'OK' ],
			],
		],
		'expected' => [
			'body'        => [
				'url'         => 'http://example.org/?nowprocket=1&no_optimize=1',
				'config'      => [
					'is_mobile'      => false,
					'is_home'        => true,
					'rucss_safelist' => [ '.keep-me' ],
					'skip_attr'      => [ 'data-skip' ],
				],
				'credentials' => $credentials,
			],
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
					'orginalCSS_size' => 650,
				],
			],
			'logged'      => false,
		],
	],
	'testShouldHonourTheApiOverrideMobileAndFilteredUrl' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/sample-page',
			'is_mobile'      => true,
			'request_config' => $request_config,
			'timeout'        => 14,
			'constants'      => [ 'WP_ROCKET_SAAS_API_URL' => 'https://saas-staging.example.org/' ],
			'filtered_url'   => 'http://example.org/sample-page/?nowprocket=1&no_optimize=1&lang=fr',
			'api_url'        => 'https://saas-staging.example.org/api/',
			'response'       => [
				'body'     => json_encode(
					[
						'returnvalue' => [
							'code'     => 200,
							'status'   => 'completed',
							'contents' => [
								'shakedCSS' => $css,
							],
						],
					]
				),
				'response' => [ 'code' => 200, 'message' => 'OK' ],
			],
		],
		'expected' => [
			'body'        => [
				'url'         => 'http://example.org/sample-page/?nowprocket=1&no_optimize=1&lang=fr',
				'config'      => [
					'is_mobile'      => true,
					'is_home'        => false,
					'rucss_safelist' => [ '.keep-me' ],
					'skip_attr'      => [ 'data-skip' ],
				],
				'credentials' => $credentials,
			],
			'outcome'     => 'success',
			'code'        => 200,
			'job_details' => [
				'code'     => 200,
				'status'   => 'completed',
				'message'  => '',
				'contents' => [
					'success'         => true,
					'shakedCSS'       => $css,
					'shakedCSS_size'  => strlen( $css ),
					'orginalCSS_size' => 0,
				],
			],
			'logged'      => false,
		],
	],
	'testShouldNormaliseSaasFailureAndScrubTheLog' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/missing',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 26,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => $failed_body,
				'response' => [ 'code' => 200, 'message' => 'OK' ],
			],
		],
		'expected' => [
			'outcome'          => 'saas_failed',
			'code'             => 500,
			'job_details'      => [
				'code'    => 500,
				'status'  => 'failed',
				'message' => 'Page returned 404',
			],
			'logged'           => true,
			'log_contains'     => [ '"code":500', 'Page returned 404', '[redacted]', 'saas_failed' ],
			'log_not_contains' => [ 'fake-key-0123456789abcdef', 'test@example.org', 'credentials' ],
		],
	],
	'testShouldTruncateTheCssInTheLogWhenTheCssIsMissingFromAnAnswer' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/empty',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 26,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => json_encode(
					[
						'returnvalue' => [
							'code'     => 200,
							'status'   => 'completed',
							'message'  => 'Treeshaked successfully!',
							'contents' => [
								'shakedCSS'      => '',
								'shakedCSS_size' => 0,
							],
						],
					]
				),
				'response' => [ 'code' => 200, 'message' => 'OK' ],
			],
		],
		'expected' => [
			'outcome'          => 'no_css',
			'code'             => 200,
			'job_details'      => [
				'code'    => 200,
				'status'  => 'completed',
				'message' => 'Treeshaked successfully!',
			],
			'logged'           => true,
			'log_contains'     => [ '[0 bytes]', 'no_css' ],
			'log_not_contains' => [ 'fake-key-0123456789abcdef' ],
		],
	],
	'testShouldReturnTimeoutOnCurlTimeout' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/slow',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 12,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out after 12001 milliseconds with 0 bytes received' ),
		],
		'expected' => [
			'outcome'          => 'timeout',
			'code'             => 0,
			'job_details'      => [],
			'logged'           => true,
			'log_contains'     => [ 'cURL error 28' ],
			'log_not_contains' => [ 'fake-key-0123456789abcdef' ],
		],
	],
	'testShouldReturnTransportErrorOnOtherErrors' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => new WP_Error( 'http_request_failed', 'cURL error 6: Could not resolve host' ),
		],
		'expected' => [
			'outcome'     => 'transport_error',
			'code'        => 0,
			'job_details' => [],
			'logged'      => true,
		],
	],
	'testShouldReturnNoLicenceOnHttp401WithoutTouchingOptions' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => json_encode( [ 'code' => 401, 'message' => 'Unauthorized' ] ),
				'response' => [ 'code' => 401, 'message' => 'Unauthorized' ],
			],
		],
		'expected' => [
			'outcome'     => 'no_licence',
			'code'        => 401,
			'job_details' => [],
			'logged'      => true,
		],
	],
	'testShouldReturnNoLicenceOnBodyCode401' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => json_encode(
					[
						'code'    => 401,
						'message' => 'Bad credentials',
					]
				),
				'response' => [ 'code' => 200, 'message' => 'OK' ],
			],
		],
		'expected' => [
			'outcome'     => 'no_licence',
			'code'        => 401,
			'job_details' => [],
			'logged'      => true,
		],
	],
	'testShouldReturnSaasFailedOnReturnvalueCode401' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => json_encode(
					[
						'returnvalue' => [
							'code'    => 401,
							'status'  => 'failed',
							'message' => 'Bad credentials',
						],
					]
				),
				'response' => [ 'code' => 200, 'message' => 'OK' ],
			],
		],
		'expected' => [
			'outcome'     => 'saas_failed',
			'code'        => 401,
			'job_details' => [
				'code'    => 401,
				'status'  => 'failed',
				'message' => 'Bad credentials',
			],
			'logged'      => true,
		],
	],
	'testShouldReturnPausedOnFeatureDisabledWithoutWritingThePause' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'headers'  => [ 'retry-after' => '600' ],
				'body'     => json_encode( [ 'code' => 403, 'error' => 'Feature Disabled' ] ),
				'response' => [ 'code' => 200, 'message' => 'OK' ],
			],
		],
		'expected' => [
			'outcome'     => 'paused',
			'code'        => 200,
			'job_details' => [],
			'logged'      => true,
		],
	],
	'testShouldReturnUnknownOnNonJson' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => '<html>Bad gateway</html>',
				'response' => [ 'code' => 200, 'message' => 'OK' ],
			],
		],
		'expected' => [
			'outcome'      => 'unknown',
			'code'         => 200,
			'job_details'  => [],
			'logged'       => true,
			'log_contains' => [ 'Bad gateway' ],
		],
	],
	'testShouldReturnUnknownOnHttpError' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => $success_body,
				'response' => [ 'code' => 502, 'message' => 'Bad Gateway' ],
			],
		],
		'expected' => [
			'outcome'     => 'unknown',
			'code'        => 502,
			'job_details' => [],
			'logged'      => true,
		],
	],
	'testShouldReturnUnknownOnAFailureWithoutCodeOrError' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => json_encode( [ 'returnvalue' => [ 'status' => 'failed', 'message' => 'Oops' ] ] ),
				'response' => [ 'code' => 200, 'message' => 'OK' ],
			],
		],
		'expected' => [
			'outcome'     => 'unknown',
			'code'        => 200,
			'job_details' => [],
			'logged'      => true,
		],
	],
	'testShouldUseTheErrorAndCode400OnAFailureWithoutCodeOrMessage' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => json_encode( [ 'returnvalue' => [ 'status' => 'failed', 'error' => 'Page unreachable' ] ] ),
				'response' => [ 'code' => 200, 'message' => 'OK' ],
			],
		],
		'expected' => [
			'outcome'     => 'saas_failed',
			'code'        => 400,
			'job_details' => [
				'code'    => 400,
				'status'  => 'failed',
				'message' => 'Page unreachable',
			],
			'logged'      => true,
		],
	],
	'testShouldReturnUnknownWithoutStatusNorCss' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => json_encode( [ 'returnvalue' => [ 'code' => 200, 'contents' => [] ] ] ),
				'response' => [ 'code' => 200, 'message' => 'OK' ],
			],
		],
		'expected' => [
			'outcome'     => 'unknown',
			'code'        => 200,
			'job_details' => [],
			'logged'      => true,
		],
	],
	'testShouldReturnNoCssWhenTheCssIsNotAString' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => json_encode(
					[
						'returnvalue' => [
							'status'   => 'completed',
							'error'    => 'No stylesheet',
							'contents' => [ 'shakedCSS' => [ 'a' ] ],
						],
					]
				),
				'response' => [ 'code' => 200, 'message' => 'OK' ],
			],
		],
		'expected' => [
			'outcome'     => 'no_css',
			'code'        => 400,
			'job_details' => [
				'code'    => 400,
				'status'  => 'completed',
				'message' => 'No stylesheet',
			],
			'logged'      => true,
		],
	],
	'testShouldDefaultTheCodeAndStatusOfASuccess' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => json_encode(
					[
						'returnvalue' => [
							'contents' => [
								'shakedCSS'       => $css,
								'shakedCSS_size'  => '12',
								'orginalCSS_size' => '650',
							],
						],
					]
				),
				'response' => [ 'code' => 200, 'message' => 'OK' ],
			],
		],
		'expected' => [
			'outcome'     => 'success',
			'code'        => 200,
			'job_details' => [
				'code'     => 200,
				'status'   => 'completed',
				'message'  => '',
				'contents' => [
					'success'         => true,
					'shakedCSS'       => $css,
					'shakedCSS_size'  => 12,
					'orginalCSS_size' => 650,
				],
			],
			'logged'      => false,
		],
	],
	'testShouldReturnPausedOnAFeatureDisabledReturnValue' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => json_encode( [ 'returnvalue' => [ 'code' => 403, 'error' => 'Feature Disabled' ] ] ),
				'response' => [ 'code' => 503, 'message' => 'Service Unavailable' ],
			],
		],
		'expected' => [
			'outcome'     => 'paused',
			'code'        => 503,
			'job_details' => [],
			'logged'      => true,
		],
	],
	'testShouldReturnNoLicenceOnBodyCode403' => [
		'config'   => [
			'settings'       => $settings,
			'url'            => 'http://example.org/page',
			'is_mobile'      => false,
			'request_config' => $request_config,
			'timeout'        => 20,
			'constants'      => [],
			'api_url'        => 'https://saas.wp-rocket.me/api/',
			'response'       => [
				'body'     => json_encode( [ 'code' => 403, 'message' => 'Forbidden' ] ),
				'response' => [ 'code' => 403, 'message' => 'Forbidden' ],
			],
		],
		'expected' => [
			'outcome'     => 'no_licence',
			'code'        => 401,
			'job_details' => [],
			'logged'      => true,
		],
	],
];
