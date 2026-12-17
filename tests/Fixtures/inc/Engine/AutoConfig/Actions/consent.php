<?php

return [
	'testConsentShouldBeSaved'     => [
		'config'   => [
			'user_id' => 7,
			'given'   => true,
			'mocks'   => [
				'credentials.grant_consent'    => [
					'times' => 1,
					'with'  => [ 7 ],
				],
				'credentials.withdraw_consent' => [ 'times' => 0 ],
			],
		],
		'expected' => [ 'success' => true ],
	],
	'testConsentShouldBeWithdrawn' => [
		'config'   => [
			'user_id' => 7,
			'given'   => false,
			'mocks'   => [
				'credentials.grant_consent'    => [ 'times' => 0 ],
				'credentials.withdraw_consent' => [
					'times' => 1,
					'with'  => [ 7 ],
				],
			],
		],
		'expected' => [ 'success' => true ],
	],
];
