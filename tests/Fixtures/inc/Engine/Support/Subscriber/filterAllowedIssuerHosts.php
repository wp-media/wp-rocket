<?php

return [
	'otherProductIsUntouched'           => [
		'config'   => [
			'hosts'    => [ 'other.com' ],
			'product'  => 'other',
			'constant' => 'https://staging.wp-rocket.me/x',
		],
		'expected' => [ 'hosts' => [ 'other.com' ] ],
	],
	'emptyProductIsUntouched'           => [
		'config'   => [
			'hosts'    => [ 'other.com' ],
			'product'  => '',
			'constant' => false,
		],
		'expected' => [ 'hosts' => [ 'other.com' ] ],
	],
	'otherProductNonArray'              => [
		'config'   => [
			'hosts'    => 'foo',
			'product'  => 'other',
			'constant' => false,
		],
		'expected' => [ 'hosts' => 'foo' ],
	],
	'default'                           => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => false,
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'incomingHostsReplaced'             => [
		'config'   => [
			'hosts'    => [ 'other.com' ],
			'product'  => 'wprocket',
			'constant' => false,
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'nonArrayHosts'                     => [
		'config'   => [
			'hosts'    => 'foo',
			'product'  => 'wprocket',
			'constant' => false,
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'stagingConstant'                   => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => 'https://staging.wp-rocket.me/wp-json/grnd/v1/token',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me', 'staging.wp-rocket.me' ] ],
	],
	'deepSubdomainConstant'             => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => 'https://a.b.wp-rocket.me/token',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me', 'a.b.wp-rocket.me' ] ],
	],
	'constantSameAsDefault'             => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => 'https://wp-rocket.me/wp-json/grnd/v1/token',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'uppercaseHost'                     => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => 'https://STAGING.WP-Rocket.me/token',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me', 'staging.wp-rocket.me' ] ],
	],
	'untrimmedConstant'                 => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => "  https://staging.wp-rocket.me/token \n",
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me', 'staging.wp-rocket.me' ] ],
	],
	// The override must stay in the wp-rocket.me domain: any other host is ignored.
	'otherDomainConstant'               => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => 'https://staging.example.org/token',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'lookalikeSuffixConstant'           => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => 'https://evilwp-rocket.me/token',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'defaultAsSubdomainOfOtherConstant' => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => 'https://wp-rocket.me.evil.com/token',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	// The real host of this URL is evil.com, so it is ignored.
	'userinfoUrl'                       => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => 'https://wp-rocket.me@evil.com/',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	// The real host of this URL is wp-rocket.me, so it is allowed (and deduplicated).
	'userinfoWithDefaultHost'           => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => 'https://evil.com@wp-rocket.me/token',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'arrayConstant'                     => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => [ 'https://evil.com' ],
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'intConstant'                       => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => 123,
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'emptyConstant'                     => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => '',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'whitespaceConstant'                => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => '   ',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'unparseableConstant'               => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => 'http:///',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
	'hostlessConstant'                  => [
		'config'   => [
			'hosts'    => [],
			'product'  => 'wprocket',
			'constant' => 'not a url',
		],
		'expected' => [ 'hosts' => [ 'wp-rocket.me' ] ],
	],
];
