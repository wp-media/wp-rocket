<?php

$css = str_repeat( 'a{color:red}', 20 );

return [
	'testShouldReturnTimeoutOnCurl28'                     => [
		'config'   => [ 'error' => 'cURL error 28: Operation timed out after 12001 milliseconds' ],
		'expected' => [ 'outcome' => 'timeout', 'code' => 0, 'job_details' => [] ],
	],
	'testShouldReturnTimeoutOnTimedOut'                   => [
		'config'   => [ 'error' => 'Connection timed out' ],
		'expected' => [ 'outcome' => 'timeout', 'code' => 0, 'job_details' => [] ],
	],
	'testShouldReturnTransportErrorOnOtherErrors'         => [
		'config'   => [ 'error' => 'cURL error 6: Could not resolve host' ],
		'expected' => [ 'outcome' => 'transport_error', 'code' => 0, 'job_details' => [] ],
	],
	'testShouldReturnPausedBeforeTheLicenceCheck'         => [
		'config'   => [
			'http_code' => 200,
			'body'      => [ 'code' => 403, 'error' => 'Feature Disabled' ],
		],
		'expected' => [ 'outcome' => 'paused', 'code' => 200, 'job_details' => [] ],
	],
	'testShouldReturnPausedFromTheReturnValue'            => [
		'config'   => [
			'http_code' => 200,
			'body'      => [ 'returnvalue' => [ 'error' => 'Feature Disabled' ] ],
		],
		'expected' => [ 'outcome' => 'paused', 'code' => 200, 'job_details' => [] ],
	],
	'testShouldReturnNoLicenceOnHttp401'                  => [
		'config'   => [
			'http_code' => 401,
			'body'      => 'Unauthorized',
		],
		'expected' => [ 'outcome' => 'no_licence', 'code' => 401, 'job_details' => [] ],
	],
	'testShouldReturnNoLicenceOnABodyCode403'             => [
		'config'   => [
			'http_code' => 200,
			'body'      => [ 'code' => 403 ],
		],
		'expected' => [ 'outcome' => 'no_licence', 'code' => 401, 'job_details' => [] ],
	],
	'testShouldReturnNoLicenceOnABodyCode401'             => [
		'config'   => [
			'http_code' => 200,
			'body'      => [ 'code' => 401 ],
		],
		'expected' => [ 'outcome' => 'no_licence', 'code' => 401, 'job_details' => [] ],
	],
	'testShouldReturnASaasFailureOnAReturnValueCode401'   => [
		'config'   => [
			'http_code' => 200,
			'body'      => [ 'returnvalue' => [ 'code' => 401, 'status' => 'failed', 'message' => 'Unauthorized' ] ],
		],
		'expected' => [
			'outcome'     => 'saas_failed',
			'code'        => 401,
			'job_details' => [ 'code' => 401, 'status' => 'failed', 'message' => 'Unauthorized' ],
		],
	],
	'testShouldReturnASaasFailureOnAReturnValueCode403'   => [
		'config'   => [
			'http_code' => 200,
			'body'      => [ 'returnvalue' => [ 'code' => 403, 'status' => 'failed', 'message' => 'Forbidden' ] ],
		],
		'expected' => [
			'outcome'     => 'saas_failed',
			'code'        => 403,
			'job_details' => [ 'code' => 403, 'status' => 'failed', 'message' => 'Forbidden' ],
		],
	],
	'testShouldReturnUnknownOnHttp500'                    => [
		'config'   => [
			'http_code' => 500,
			'body'      => [ 'returnvalue' => [ 'code' => 200, 'status' => 'completed', 'contents' => [ 'shakedCSS' => $css ] ] ],
		],
		'expected' => [ 'outcome' => 'unknown', 'code' => 500, 'job_details' => [] ],
	],
	'testShouldReturnUnknownWithoutReturnValue'           => [
		'config'   => [
			'http_code' => 200,
			'body'      => [ 'name' => 'rucss_jobs' ],
		],
		'expected' => [ 'outcome' => 'unknown', 'code' => 200, 'job_details' => [] ],
	],
	'testShouldReturnUnknownOnAFailureWithoutCodeNorError' => [
		'config'   => [
			'http_code' => 200,
			'body'      => [ 'returnvalue' => [ 'status' => 'failed' ] ],
		],
		'expected' => [ 'outcome' => 'unknown', 'code' => 200, 'job_details' => [] ],
	],
	'testShouldNormaliseASaasFailure'                     => [
		'config'   => [
			'http_code' => 200,
			'body'      => [ 'returnvalue' => [ 'code' => 422, 'status' => 'failed', 'error' => 'Bad page' ] ],
		],
		'expected' => [
			'outcome'     => 'saas_failed',
			'code'        => 422,
			'job_details' => [ 'code' => 422, 'status' => 'failed', 'message' => 'Bad page' ],
		],
	],
	'testShouldReturnUnknownWithoutStatusNorCss'          => [
		'config'   => [
			'http_code' => 200,
			'body'      => [ 'returnvalue' => [ 'code' => 200 ] ],
		],
		'expected' => [ 'outcome' => 'unknown', 'code' => 200, 'job_details' => [] ],
	],
	'testShouldReturnNoCssOnAnEmptyCss'                   => [
		'config'   => [
			'http_code' => 200,
			'body'      => [ 'returnvalue' => [ 'code' => 200, 'status' => 'completed', 'message' => 'Done', 'contents' => [ 'shakedCSS' => '' ] ] ],
		],
		'expected' => [
			'outcome'     => 'no_css',
			'code'        => 200,
			'job_details' => [ 'code' => 200, 'status' => 'completed', 'message' => 'Done' ],
		],
	],
	'testShouldNormaliseASuccessWithDefaults'             => [
		'config'   => [
			'http_code' => 200,
			'body'      => [ 'returnvalue' => [ 'contents' => [ 'shakedCSS' => $css ] ] ],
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
					'shakedCSS_size'  => strlen( $css ),
					'orginalCSS_size' => 0,
				],
			],
		],
	],
];
