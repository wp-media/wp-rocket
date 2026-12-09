<?php

return [
	'testShouldDelegateTheConsentFilter' => [
		'config'   => [
			'granted'          => false,
			'user_id'          => 7,
			'product'          => 'wpr-ai-auto-config',
			'delegate_returns' => true,
		],
		'expected' => true,
	],
];
