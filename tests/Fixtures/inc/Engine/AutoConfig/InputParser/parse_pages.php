<?php

return [
	'testAnEmptyPagesFieldShouldGiveNoPage' => [
		'config'   => [
			'text' => " \n\n ",
			'home' => 'https://example.com',
		],
		'expected' => [
			'values' => [],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with path' => [
		'config'   => [
			'text' => '/about/',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values' => [ 'https://example.com/about/' ],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with path on a subdirectory' => [
		'config'   => [
			'text' => '/about/',
			'home' => 'https://example.com/blog',
		],
		'expected' => [
			'values' => [ 'https://example.com/blog/about/' ],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with path with a query' => [
		'config'   => [
			'text' => '/shop/?page=2#top',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values' => [ 'https://example.com/shop/?page=2' ],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with full url' => [
		'config'   => [
			'text' => 'https://example.com/contact/',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values' => [ 'https://example.com/contact/' ],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with host in upper case' => [
		'config'   => [
			'text' => 'https://EXAMPLE.com/Contact/',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values' => [ 'https://example.com/Contact/' ],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with protocol relative' => [
		'config'   => [
			'text' => '//example.com/team/',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values' => [ 'https://example.com/team/' ],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with fragment dropped' => [
		'config'   => [
			'text' => 'https://example.com/faq/#q1',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values' => [ 'https://example.com/faq/' ],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with encoded path kept' => [
		'config'   => [
			'text' => '/caf%C3%A9/',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values' => [ 'https://example.com/caf%C3%A9/' ],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with default port is no port' => [
		'config'   => [
			'text' => 'https://example.com:443/a/',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values' => [ 'https://example.com/a/' ],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with default port on home' => [
		'config'   => [
			'text' => '/a/',
			'home' => 'https://example.com:443',
		],
		'expected' => [
			'values' => [ 'https://example.com/a/' ],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with full url in subdir' => [
		'config'   => [
			'text' => 'https://example.com/blog/about/',
			'home' => 'https://example.com/blog',
		],
		'expected' => [
			'values' => [ 'https://example.com/blog/about/' ],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with port kept' => [
		'config'   => [
			'text' => '/a/',
			'home' => 'https://example.com:8443',
		],
		'expected' => [
			'values' => [ 'https://example.com:8443/a/' ],
			'error'  => '',
		],
	],
		// The first spelling is kept.
	'testPagesShouldBeNormalised with duplicates' => [
		'config'   => [
			'text' => "/a\n/a/\nhttps://example.com/a/",
			'home' => 'https://example.com',
		],
		'expected' => [
			'values' => [ 'https://example.com/a' ],
			'error'  => '',
		],
	],
		// A path is always resolved against the site address.
	'testPagesShouldBeNormalised with subdirectory twice' => [
		'config'   => [
			'text' => '/blog/about/',
			'home' => 'https://example.com/blog',
		],
		'expected' => [
			'values' => [ 'https://example.com/blog/blog/about/' ],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with homepage dropped' => [
		'config'   => [
			'text' => "/\nhttps://example.com\nhttps://example.com/",
			'home' => 'https://example.com',
		],
		'expected' => [
			'values' => [],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with homepage of subdir' => [
		'config'   => [
			'text' => "/blog/\n/blog",
			'home' => 'https://example.com',
		],
		'expected' => [
			'values' => [ 'https://example.com/blog/' ],
			'error'  => '',
		],
	],
	'testPagesShouldBeNormalised with blank lines' => [
		'config'   => [
			'text' => "\n/a/\n\n/b/\n",
			'home' => 'https://example.com',
		],
		'expected' => [
			'values' => [ 'https://example.com/a/', 'https://example.com/b/' ],
			'error'  => '',
		],
	],
	'testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber with another host' => [
		'config'   => [
			'text' => "/fine/\n" . 'https://other.com/a/',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 2',
		],
	],
	'testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber with www is another' => [
		'config'   => [
			'text' => "/fine/\n" . 'https://www.example.com/a/',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 2',
		],
	],
	'testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber with another port' => [
		'config'   => [
			'text' => "/fine/\n" . 'https://example.com:8080/a/',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 2',
		],
	],
	'testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber with user and password' => [
		'config'   => [
			'text' => "/fine/\n" . 'https://user:pass@example.com/a/',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 2',
		],
	],
	'testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber with http on an https site' => [
		'config'   => [
			'text' => "/fine/\n" . 'http://example.com/a/',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 2',
		],
	],
	'testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber with control character' => [
		'config'   => [
			'text' => "/fine/\n" . "/a/\x1b[31m",
			'home' => 'https://example.com',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 2',
		],
	],
	'testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber with null byte' => [
		'config'   => [
			'text' => "/fine/\n" . "/a\0b/",
			'home' => 'https://example.com',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 2',
		],
	],
	'testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber with tab inside' => [
		'config'   => [
			'text' => "/fine/\n" . "/a/\tb/",
			'home' => 'https://example.com',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 2',
		],
	],
	'testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber with ftp' => [
		'config'   => [
			'text' => "/fine/\n" . 'ftp://example.com/a/',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 2',
		],
	],
	'testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber with javascript' => [
		'config'   => [
			'text' => "/fine/\n" . 'javascript:alert(1)',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 2',
		],
	],
	'testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber with relative' => [
		'config'   => [
			'text' => "/fine/\n" . 'about/',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 2',
		],
	],
	'testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber with a word' => [
		'config'   => [
			'text' => "/fine/\n" . 'about',
			'home' => 'https://example.com',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 2',
		],
	],
	'testAPageLineThatIsNotAllowedShouldBeRefusedWithItsLineNumber with too long' => [
		'config'   => [
			'text' => "/fine/\n/" . str_repeat( 'a', 2001 ),
			'home' => 'https://example.com',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 2',
		],
	],
	'testAFullAddressOutsideTheSubdirectoryShouldBeRefused with another path' => [
		'config'   => [
			'text' => 'https://example.com/other/',
			'home' => 'https://example.com/blog',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 1',
		],
	],
	'testAFullAddressOutsideTheSubdirectoryShouldBeRefused with same start' => [
		'config'   => [
			'text' => 'https://example.com/blogger/',
			'home' => 'https://example.com/blog',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 1',
		],
	],
	'testAFullAddressOutsideTheSubdirectoryShouldBeRefused with root' => [
		'config'   => [
			'text' => 'https://example.com/about/',
			'home' => 'https://example.com/blog',
		],
		'expected' => [
			'values'         => [],
			'error_contains' => 'Pages, line 1',
		],
	],
	'testMoreThanThreePagesShouldBeRefused' => [
		'config'   => [
			'text' => "/a/\n/b/\n/c/\n/d/",
			'home' => 'https://example.com',
		],
		'expected' => [
			'refused' => true,
			'values'  => [],
		],
	],
	'testMoreThanThreePagesShouldBeRefused with duplicates and the homepage not counted' => [
		'config'   => [
			'text' => "/a/\n/b/\n/c/\n/a/\n/",
			'home' => 'https://example.com',
		],
		'expected' => [ 'count' => 3 ],
	],
	'testAnUnreadableSiteAddressShouldBeRefused' => [
		'config'   => [
			'text' => '/a/',
			'home' => 'not an address',
		],
		'expected' => [ 'refused' => true ],
	],
];
