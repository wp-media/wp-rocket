<?php

$plugin = function ( $name, $version = '1.0' ) {
	return [
		'name'    => $name,
		'version' => $version,
	];
};

$many = [];

for ( $i = 1; $i <= 300; $i++ ) {
	$many[] = $plugin( 'Plugin number ' . $i, '1.' . $i );
}

// Names of 100 characters with a version of 60 characters: 200 of them are over 16384 bytes.
$heavy = [];

for ( $i = 1; $i <= 250; $i++ ) {
	$heavy[] = $plugin( substr( str_repeat( 'Heavy plugin name ' . $i . ' ', 10 ), 0, 100 ), str_repeat( '1.2.', 15 ) );
}

$full = [
	'roles'    => [ 'administrator' ],
	'versions' => [
		'wordpress' => '6.8.1',
		'php'       => '8.3.35',
		'wpRocket'  => '3.25-alpha2',
	],
	'theme'    => [
		'name'    => 'Twenty Twenty-Five',
		'version' => '1.2',
	],
	'plugins'  => [ $plugin( 'Akismet Anti-spam', '5.3' ), $plugin( 'Hello Dolly', '1.7.2' ) ],
	'hosting'  => 'wpengine',
];

return [
	'testShouldBuildEveryPartOfTheContext'             => [
		'config'   => [ 'sources' => $full ],
		'expected' => [
			'context' => [
				'startedBy' => [
					'userId' => 7,
					'role'   => 'administrator',
				],
				'versions'  => [
					'wordpress' => '6.8.1',
					'php'       => '8.3.35',
					'wpRocket'  => '3.25-alpha2',
					'theme'     => [
						'name'    => 'Twenty Twenty-Five',
						'version' => '1.2',
					],
				],
				'plugins'   => [
					[
						'name'    => 'Akismet Anti-spam',
						'version' => '5.3',
					],
					[
						'name'    => 'Hello Dolly',
						'version' => '1.7.2',
					],
				],
				'hosting'   => 'wpengine',
			],
		],
	],
	'testHostilePluginNamesShouldNeverMakeTheServiceRefuseTheContext' => [
		'config'   => [
			'sources' => [
				'roles'   => [ 'administrator' ],
				'plugins' => [
					$plugin( 'Foo: Bar & Baz, Inc – Pro', 'v1.0 – beta, "x"' ),
					$plugin( "Smile \u{1F600} Plugin \u{1F680}", "1.0\n2.0" ),
					$plugin( str_repeat( 'Very long plugin name ', 30 ), str_repeat( '9', 500 ) ),
					$plugin( 'user@host', '1.0' ),
					$plugin( 'abcdefghij1234567890abcdefghij1234567890', '2.0' ),
					$plugin( 'Fine Plugin', 'abcdefghij1234567890abcdefghij12' ),
					$plugin( "Zero\u{200B}Width\u{202E}Bidi", "\u{FF11}.\u{FF10}" ),
					$plugin( 'See https://example.com/x', '1' ),
					$plugin( '   ', '1' ),
					$plugin( '', '1' ),
					$plugin( '!!!', '1' ),
					$plugin( 'Ünïcödé Plügïn', '3.0' ),
					$plugin( "Tab\tand\nnewline", '1' ),
				],
			],
		],
		'expected' => [
			'plugin_names' => [
				'Foo Bar Baz Inc - Pro',
				'Smile Plugin',
				substr( trim( str_repeat( 'Very long plugin name ', 30 ) ), 0, 100 ),
				'Fine Plugin',
				'ZeroWidthBidi',
				'Ünïcödé Plügïn',
				'Tab and newline',
			],
		],
	],
	'testAnEmptyOrRefusedVersionShouldBeUnknown'       => [
		'config'   => [
			'user_id' => 0,
			'sources' => [
				'plugins' => [ $plugin( 'No version', '' ), $plugin( 'Odd version', '@@@' ), $plugin( 'Address version', 'me@x.io' ) ],
				'theme'   => [
					'name'    => 'My Theme',
					'version' => '',
				],
			],
		],
		'expected' => [
			'context' => [
				'versions' => [
					'theme' => [
						'name'    => 'My Theme',
						'version' => 'unknown',
					],
				],
				'plugins'  => [
					[
						'name'    => 'No version',
						'version' => 'unknown',
					],
					[
						'name'    => 'Odd version',
						'version' => 'unknown',
					],
					[
						'name'    => 'Address version',
						'version' => 'unknown',
					],
				],
			],
		],
	],
	'testAThemeWithoutAUsableNameShouldBeLeftOut'      => [
		'config'   => [
			'user_id' => 0,
			'sources' => [
				'versions' => [ 'wordpress' => '6.8' ],
				'theme'    => [
					'name'    => '@@@',
					'version' => '1.0',
				],
			],
		],
		'expected' => [ 'context' => [ 'versions' => [ 'wordpress' => '6.8' ] ] ],
	],
	'testAVersionThatIsNotUsableShouldBeLeftOut'       => [
		'config'   => [
			'user_id' => 0,
			'sources' => [
				'versions' => [
					'wordpress' => '',
					'php'       => '8.3',
					'wpRocket'  => 'a@b',
				],
			],
		],
		'expected' => [ 'context' => [ 'versions' => [ 'php' => '8.3' ] ] ],
	],
	'testAUserWithoutARoleShouldBeSentWithTheNoRoleWording' => [
		'config'   => [
			'sources' => [
				'roles'    => [],
				'versions' => [ 'wordpress' => '6.8' ],
			],
		],
		'expected' => [
			'context' => [
				'startedBy' => [
					'userId' => 7,
					'role'   => 'no role',
				],
				'versions'  => [ 'wordpress' => '6.8' ],
			],
		],
	],
	'testAUserWithSeveralRolesShouldBeSentWithTheFirstRole' => [
		'config'   => [
			'sources' => [
				'roles'    => [ 'editor', 'shop_manager' ],
				'versions' => [ 'wordpress' => '6.8' ],
			],
		],
		'expected' => [
			'context' => [
				'startedBy' => [
					'userId' => 7,
					'role'   => 'editor',
				],
				'versions'  => [ 'wordpress' => '6.8' ],
			],
		],
	],
	'testARoleThatIsNotASlugShouldBeMadeValid'         => [
		'config'   => [
			'sources' => [
				'roles'    => [ 'Shop Manager: EU' ],
				'versions' => [ 'wordpress' => '6.8' ],
			],
		],
		'expected' => [
			'context' => [
				'startedBy' => [
					'userId' => 7,
					'role'   => 'Shop Manager EU',
				],
				'versions'  => [ 'wordpress' => '6.8' ],
			],
		],
	],
	'testARoleThatLooksLikeAKeyShouldBeSentAsNoRole'     => [
		'config'   => [
			'sources' => [
				'roles'    => [ 'abcdefghij1234567890abcdefghij12' ],
				'versions' => [ 'wordpress' => '6.8' ],
			],
		],
		'expected' => [
			'context' => [
				'startedBy' => [
					'userId' => 7,
					'role'   => 'no role',
				],
				'versions'  => [ 'wordpress' => '6.8' ],
			],
		],
	],
	'testAUserIdBelowOneShouldNotBeSent'               => [
		'config'   => [
			'user_id' => 0,
			'sources' => [
				'roles'    => [ 'administrator' ],
				'versions' => [ 'wordpress' => '6.8' ],
			],
		],
		'expected' => [ 'context' => [ 'versions' => [ 'wordpress' => '6.8' ] ] ],
	],
	'testAnUnknownHostingShouldBeLeftOut'              => [
		'config'   => [
			'user_id' => 0,
			'sources' => [
				'versions' => [ 'wordpress' => '6.8' ],
				'hosting'  => '',
			],
		],
		'expected' => [ 'context' => [ 'versions' => [ 'wordpress' => '6.8' ] ] ],
	],
	'testHostingShouldBeCleaned'                       => [
		'config'   => [
			'user_id' => 0,
			'sources' => [
				'versions' => [ 'wordpress' => '6.8' ],
				'hosting'  => 'one.com',
			],
		],
		'expected' => [
			'context' => [
				'versions' => [ 'wordpress' => '6.8' ],
				'hosting'  => 'one.com',
			],
		],
	],
	'testNothingToSendShouldGiveAnEmptyContext'        => [
		'config'   => [
			'user_id' => 0,
			'sources' => [],
		],
		'expected' => [ 'context' => [] ],
	],
	'testThreeHundredPluginsShouldBeCutToTwoHundred'   => [
		'config'   => [ 'sources' => [ 'plugins' => $many ] ],
		'expected' => [
			'plugin_count'            => 200,
			'keeps_the_first_plugins' => true,
		],
	],
	'testPluginsShouldBeDroppedFromTheEndUntilTheContextFitsTheSize' => [
		'config'   => [ 'sources' => array_merge( $full, [ 'plugins' => $heavy ] ) ],
		'expected' => [
			'plugin_count_below'      => 200,
			'keeps_the_first_plugins' => true,
		],
	],
];
