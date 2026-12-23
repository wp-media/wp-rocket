<?php

return [
	'testAJobTheServiceSucceededShouldBecomeFinalWithItsResult'      => [
		'config'   => [
			'http' => [
				'status' => 200,
				'body'   => [
					'state'  => 'succeeded',
					'result' => [
						'outcome' => 'succeeded',
						'restore' => [ 'verified' => true ],
						'enabled' => [ [ 'option' => 'minify_css' ] ],
						'disabled' => [],
					],
				],
			],
		],
		'expected' => [
			'state'    => 'final',
			'requests' => 1,
			'revokes'  => 1,
			'outcome'  => 'succeeded',
		],
	],
	'testAJobTheServiceFailedShouldBecomeFinal'                      => [
		'config'   => [
			'http' => [
				'status' => 200,
				'body'   => [ 'state' => 'failed' ],
			],
		],
		'expected' => [
			'state'    => 'final',
			'requests' => 1,
			'revokes'  => 1,
		],
	],
	'testAJobTheServiceStillRunsShouldBeAbandoned'                   => [
		'config'   => [
			'http' => [
				'status' => 200,
				'body'   => [ 'state' => 'running' ],
			],
		],
		'expected' => [
			'state'    => 'abandoned',
			'requests' => 1,
			'revokes'  => 1,
		],
	],
	'testAJobTheServiceDoesNotKnowShouldBeAbandoned'                 => [
		'config'   => [
			'http' => [
				'status' => 404,
				'body'   => [ 'error' => 'Not found' ],
			],
		],
		'expected' => [
			'state'    => 'abandoned',
			'requests' => 1,
			'revokes'  => 1,
		],
	],
	'testAJobTheServiceCannotBeReachedForShouldBeAbandoned'          => [
		'config'   => [
			'http' => [ 'error' => 'Connection timed out' ],
		],
		'expected' => [
			'state'    => 'abandoned',
			'requests' => 1,
			'revokes'  => 1,
		],
	],
	'testAJobWithoutAServiceIdShouldBeAbandonedWithoutAskingTheService' => [
		'config'   => [ 'id' => '' ],
		'expected' => [
			'state'    => 'abandoned',
			'requests' => 0,
			'revokes'  => 1,
		],
	],
	'testAJobAbandonedHereShouldHaveItsSettingsPutBackByThePlugin'    => [
		'config'   => [
			'http'     => [
				'status' => 200,
				'body'   => [ 'state' => 'running' ],
			],
			'settings' => [ 'lazyload' => 1, 'lazyload_iframes' => 1 ],
			'copy'     => [ 'lazyload' => 0, 'lazyload_iframes' => 1 ],
		],
		'expected' => [
			'state'           => 'abandoned',
			'requests'        => 1,
			'revokes'         => 1,
			'changed'         => true,
			'settings'        => [ 'lazyload' => 0, 'lazyload_iframes' => 1 ],
			'plugin_restored' => 'full',
		],
	],
	'testASettingAbsentAtStartAndTurnedOnByTheTestShouldBeRemovedAgain' => [
		'config'   => [
			'http'     => [
				'status' => 200,
				'body'   => [ 'state' => 'running' ],
			],
			'settings' => [ 'lazyload' => 1, 'lazyload_css_bg_img' => 1 ],
			'copy'     => [ 'lazyload' => 0 ],
			'absent'   => [ 'lazyload_css_bg_img' ],
		],
		'expected' => [
			'state'           => 'abandoned',
			'requests'        => 1,
			'revokes'         => 1,
			'changed'         => true,
			'settings'        => [ 'lazyload' => 0 ],
			'missing'         => [ 'lazyload_css_bg_img' ],
			'plugin_restored' => 'full',
		],
	],
	'testAFailedRestoreShouldBeTriedOncePerRequestAndWaitForItsRetry' => [
		'config'   => [
			'http'     => [
				'status' => 200,
				'body'   => [ 'state' => 'running' ],
			],
			'settings' => [ 'lazyload' => 1 ],
			'copy'     => [ 'lazyload' => 0 ],
			'fails'    => true,
		],
		'expected' => [
			'state'         => 'abandoned',
			'requests'      => 1,
			'revokes'       => 1,
			'failed_writes' => 1,
			'attempts'      => 1,
		],
	],
	'testAJobTheServiceProvedRestoredShouldOnlyDropTheCopy'         => [
		'config'   => [
			'http'     => [
				'status' => 200,
				'body'   => [
					'state'  => 'succeeded',
					'result' => [
						'outcome' => 'succeeded',
						'restore' => [ 'verified' => true, 'mode' => 'full' ],
					],
				],
			],
			'settings' => [ 'lazyload' => 1 ],
			'copy'     => [ 'lazyload' => 0 ],
		],
		'expected' => [
			'state'           => 'final',
			'requests'        => 1,
			'revokes'         => 1,
			'changed'         => false,
			'settings'        => [ 'lazyload' => 1 ],
			'plugin_restored' => '',
		],
	],
];
