<?php

$insert = '/INSERT IGNORE/';

return [
	'testShouldLetOneRequestThrough' => [
		'config'   => [
			'now'     => 1000,
			'queries' => [
				[
					'pattern' => '/INSERT IGNORE INTO `wp_options`.*rocket_auto_config_lock.*1000/s',
					'result'  => 1,
				],
			],
		],
		'expected' => true,
	],
	'testShouldRefuseWhenTheLockIsHeldAndFresh' => [
		'config'   => [
			'now'     => 1000,
			'queries' => [
				[
					'pattern' => $insert,
					'result'  => 0,
				],
			],
			'get_var' => '950',
		],
		'expected' => false,
	],
	'testShouldTakeOverALockOlderThanTwoMinutes' => [
		'config'   => [
			'now'     => 1000,
			'queries' => [
				[
					'pattern' => $insert,
					'result'  => 0,
				],
				[
					'pattern' => '/UPDATE `wp_options` SET `option_value` = 1000 WHERE `option_name` = rocket_auto_config_lock AND `option_value` = 800/',
					'result'  => 1,
				],
			],
			'get_var' => '800',
		],
		'expected' => true,
	],
	'testShouldNotTakeOverWhenAnotherRequestDidFirst' => [
		'config'   => [
			'now'     => 1000,
			'queries' => [
				[
					'pattern' => $insert,
					'result'  => 0,
				],
				[
					'pattern' => '/UPDATE/',
					'result'  => 0,
				],
			],
			'get_var' => '800',
		],
		'expected' => false,
	],
	'testShouldRefuseWhenTheLockVanishedBetweenTheTwoQueries' => [
		'config'   => [
			'now'     => 1000,
			'queries' => [ [ 'result' => 0 ] ],
			'get_var' => null,
		],
		'expected' => false,
	],
	'testShouldKeepALockOneSecondInsideTheLimit' => [
		'config'   => [
			'now'     => 1000,
			'queries' => [ [ 'result' => 0 ] ],
			'get_var' => '881',
		],
		'expected' => false,
	],
];
