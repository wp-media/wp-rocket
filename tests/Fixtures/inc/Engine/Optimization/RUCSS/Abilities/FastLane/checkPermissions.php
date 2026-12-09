<?php

return [
	'testShouldRefuseWithoutTheCapability'         => [
		'config'   => [
			'can'                => false,
			'auto_config_caller' => true,
		],
		'expected' => false,
	],
	'testShouldRefuseAnotherCaller'                => [
		'config'   => [
			'can'                => true,
			'auto_config_caller' => false,
		],
		'expected' => false,
	],
	'testShouldAllowTheAutoConfigCallerWithTheCap' => [
		'config'   => [
			'can'                => true,
			'auto_config_caller' => true,
		],
		'expected' => true,
	],
];
