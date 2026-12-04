<?php

return [
	'testShouldReadTheConsentGiven' => [
		'config'   => [
			'user_id' => 7,
			'meta'    => '1',
		],
		'expected' => true,
	],
	'testShouldReadTheConsentMissing' => [
		'config'   => [
			'user_id' => 7,
			'meta'    => '',
		],
		'expected' => false,
	],
];
