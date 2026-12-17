<?php

return [
	'testShouldDelegateTheConsentFilter' => [
		'config'   => [
			'granted'          => false,
			'user_id'          => 7,
			'product'          => 'wprocket-ai-config',
			'delegate_returns' => true,
		],
		'expected' => true,
	],
];
