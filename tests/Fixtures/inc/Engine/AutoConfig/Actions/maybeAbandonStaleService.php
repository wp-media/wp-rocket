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
];
