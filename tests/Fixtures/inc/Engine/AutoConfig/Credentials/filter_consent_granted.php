<?php

return [
	'testConsentFilterShouldAnswerFromItsOwnConsentForItsProduct: consent given' => [
		'config'   => [
			'granted' => false,
			'user_id' => 7,
			'product' => 'wprocket-ai-config',
			'meta'    => '1',
		],
		'expected' => true,
	],
	'testConsentFilterShouldAnswerFromItsOwnConsentForItsProduct: consent missing' => [
		'config'   => [
			'granted' => true,
			'user_id' => 7,
			'product' => 'wprocket-ai-config',
			'meta'    => '',
		],
		'expected' => false,
	],
	'testConsentFilterShouldReturnTheDefaultForAnyOtherProduct: granted' => [
		'config'   => [
			'granted' => true,
			'user_id' => 7,
			'product' => 'wprocket',
		],
		'expected' => true,
	],
	'testConsentFilterShouldReturnTheDefaultForAnyOtherProduct: not granted' => [
		'config'   => [
			'granted' => false,
			'user_id' => 7,
			'product' => 'wprocket',
		],
		'expected' => false,
	],
];
