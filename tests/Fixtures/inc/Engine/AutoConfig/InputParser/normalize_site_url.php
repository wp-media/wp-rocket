<?php

return [
	'testShouldKeepAnAddressOfTheSite'           => [
		'config'   => [
			'url'  => 'https://example.com/contact/',
			'home' => 'https://example.com',
		],
		'expected' => 'https://example.com/contact/',
	],
	'testShouldLowercaseTheHost'                 => [
		'config'   => [
			'url'  => 'https://EXAMPLE.com/About/',
			'home' => 'https://example.com',
		],
		'expected' => 'https://example.com/About/',
	],
	'testShouldRemoveTheDefaultPort'             => [
		'config'   => [
			'url'  => 'https://example.com:443/about/',
			'home' => 'https://example.com',
		],
		'expected' => 'https://example.com/about/',
	],
	'testShouldKeepTheSamePort'                  => [
		'config'   => [
			'url'  => 'http://example.com:8080/about/',
			'home' => 'http://example.com:8080',
		],
		'expected' => 'http://example.com:8080/about/',
	],
	'testShouldRefuseAnotherPort'                => [
		'config'   => [
			'url'  => 'https://example.com:8443/about/',
			'home' => 'https://example.com',
		],
		'expected' => null,
	],
	'testShouldRefuseAnotherHost'                => [
		'config'   => [
			'url'  => 'https://other.example.org/about/',
			'home' => 'https://example.com',
		],
		'expected' => null,
	],
	'testShouldRefuseAnotherScheme'              => [
		'config'   => [
			'url'  => 'http://example.com/about/',
			'home' => 'https://example.com',
		],
		'expected' => null,
	],
	'testShouldRefuseAScheme that is not http'   => [
		'config'   => [
			'url'  => 'ftp://example.com/about/',
			'home' => 'https://example.com',
		],
		'expected' => null,
	],
	'testShouldRefuseAUserName'                  => [
		'config'   => [
			'url'  => 'https://user:secret@example.com/about/',
			'home' => 'https://example.com',
		],
		'expected' => null,
	],
	'testShouldDropTheFragment'                  => [
		'config'   => [
			'url'  => 'https://example.com/about/#team',
			'home' => 'https://example.com',
		],
		'expected' => 'https://example.com/about/',
	],
	'testShouldKeepTheQuery'                     => [
		'config'   => [
			'url'  => 'https://example.com/?p=5#top',
			'home' => 'https://example.com',
		],
		'expected' => 'https://example.com/?p=5',
	],
	'testShouldKeepAnAddressInsideTheSubdirectory' => [
		'config'   => [
			'url'  => 'https://example.com/blog/about/',
			'home' => 'https://example.com/blog',
		],
		'expected' => 'https://example.com/blog/about/',
	],
	'testShouldRefuseAnAddressOutsideTheSubdirectory' => [
		'config'   => [
			'url'  => 'https://example.com/blogger/about/',
			'home' => 'https://example.com/blog',
		],
		'expected' => null,
	],
	'testShouldRefuseARelativePath'              => [
		'config'   => [
			'url'  => '/about/',
			'home' => 'https://example.com',
		],
		'expected' => null,
	],
	'testShouldRefuseAHash'                      => [
		'config'   => [
			'url'  => '#',
			'home' => 'https://example.com',
		],
		'expected' => null,
	],
	'testShouldRefuseAControlCharacter'          => [
		'config'   => [
			'url'  => "https://example.com/a\x00b/",
			'home' => 'https://example.com',
		],
		'expected' => null,
	],
	'testShouldRefuseAnEmptyAddress'             => [
		'config'   => [
			'url'  => '  ',
			'home' => 'https://example.com',
		],
		'expected' => null,
	],
];
