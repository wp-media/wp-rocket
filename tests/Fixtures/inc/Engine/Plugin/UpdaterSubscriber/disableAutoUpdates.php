<?php

return [
	'testShouldReturnIncomingTrueWhenNotWPRocket'         => [
		'config'   => [
			'update'  => true,
			'item'    => (object) [ 'plugin' => 'other/other.php' ],
			'filter'  => false,
			'applied' => false,
		],
		'expected' => true,
	],
	'testShouldReturnIncomingFalseWhenNotWPRocket'        => [
		'config'   => [
			'update'  => false,
			'item'    => (object) [ 'plugin' => 'other/other.php' ],
			'filter'  => false,
			'applied' => false,
		],
		'expected' => false,
	],
	'testShouldReturnIncomingNullWhenNotWPRocket'         => [
		'config'   => [
			'update'  => null,
			'item'    => (object) [ 'plugin' => 'other/other.php' ],
			'filter'  => false,
			'applied' => false,
		],
		'expected' => null,
	],
	'testShouldReturnIncomingWhenItemHasNoPlugin'         => [
		'config'   => [
			'update'  => true,
			'item'    => (object) [],
			'filter'  => false,
			'applied' => false,
		],
		'expected' => true,
	],
	'testShouldReturnFalseWhenFilterFalseAndIncomingTrue' => [
		'config'   => [
			'update'  => true,
			'item'    => (object) [ 'plugin' => 'wp-rocket/wp-rocket.php' ],
			'filter'  => false,
			'applied' => true,
		],
		'expected' => false,
	],
	'testShouldReturnFalseWhenFilterFalseAndIncomingNull' => [
		'config'   => [
			'update'  => null,
			'item'    => (object) [ 'plugin' => 'wp-rocket/wp-rocket.php' ],
			'filter'  => false,
			'applied' => true,
		],
		'expected' => false,
	],
	'testShouldReturnIncomingTrueWhenFilterTrue'          => [
		'config'   => [
			'update'  => true,
			'item'    => (object) [ 'plugin' => 'wp-rocket/wp-rocket.php' ],
			'filter'  => true,
			'applied' => true,
		],
		'expected' => true,
	],
	'testShouldReturnIncomingFalseWhenFilterTrue'         => [
		'config'   => [
			'update'  => false,
			'item'    => (object) [ 'plugin' => 'wp-rocket/wp-rocket.php' ],
			'filter'  => true,
			'applied' => true,
		],
		'expected' => false,
	],
	'testShouldReturnIncomingNullWhenFilterTrue'          => [
		'config'   => [
			'update'  => null,
			'item'    => (object) [ 'plugin' => 'wp-rocket/wp-rocket.php' ],
			'filter'  => true,
			'applied' => true,
		],
		'expected' => null,
	],
	'testShouldReturnIncomingWhenFilterTrueAndPackage'    => [
		'config'   => [
			'update'  => true,
			'item'    => (object) [
				'plugin'  => 'wp-rocket/wp-rocket.php',
				'package' => 'https://api.wp-rocket.me/key/wp-rocket_3.1.zip',
			],
			'filter'  => true,
			'applied' => true,
		],
		'expected' => true,
	],
	'testShouldReturnFalseWhenFilterTrueAndEmptyPackage'  => [
		'config'   => [
			'update'  => true,
			'item'    => (object) [
				'plugin'  => 'wp-rocket/wp-rocket.php',
				'package' => '',
			],
			'filter'  => true,
			'applied' => true,
		],
		'expected' => false,
	],
	'testShouldReturnFalseWhenFilterTrueAndEmptyPackageAndIncomingNull' => [
		'config'   => [
			'update'  => null,
			'item'    => (object) [
				'plugin'  => 'wp-rocket/wp-rocket.php',
				'package' => '',
			],
			'filter'  => true,
			'applied' => true,
		],
		'expected' => false,
	],
];
