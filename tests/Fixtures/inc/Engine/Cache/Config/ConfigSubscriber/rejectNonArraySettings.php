<?php

$settings = [
	'cache_mobile'     => 1,
	'cdn'              => 0,
	'consumer_key'     => 'key',
	'consumer_email'   => 'email@example.org',
	'cache_reject_uri' => [ '/members/' ],
];

return [
	'testShouldKeepSettingsWhenSavingFalse'               => [
		'config'   => [
			'value'     => false,
			'old_value' => $settings,
		],
		'expected' => $settings,
	],
	'testShouldKeepSettingsWhenSavingNull'                => [
		'config'   => [
			'value'     => null,
			'old_value' => $settings,
		],
		'expected' => $settings,
	],
	'testShouldKeepSettingsWhenSavingString'              => [
		'config'   => [
			'value'     => 'abc',
			'old_value' => $settings,
		],
		'expected' => $settings,
	],
	'testShouldWriteNothingWhenSavingFalseAndNoSettings'  => [
		'config'   => [
			'value'     => false,
			'old_value' => false,
		],
		'expected' => false,
	],
	'testShouldWriteNothingWhenSavingNullAndNoSettings'   => [
		'config'   => [
			'value'     => null,
			'old_value' => false,
		],
		'expected' => false,
	],
	'testShouldWriteNothingWhenSavingStringAndNoSettings' => [
		'config'   => [
			'value'     => 'abc',
			'old_value' => false,
		],
		'expected' => false,
	],
];
