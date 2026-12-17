<?php

return [
	'testShouldUntrailslashTheHome'                   => [
		'config'   => [ 'url' => 'http://example.org/' ],
		'expected' => [ 'row_url' => 'http://example.org', 'reason' => '' ],
	],
	'testShouldUntrailslashAPage'                     => [
		'config'   => [ 'url' => 'http://example.org/sample-page/' ],
		'expected' => [ 'row_url' => 'http://example.org/sample-page', 'reason' => '' ],
	],
	'testShouldKeepAChildPagePath'                    => [
		'config'   => [ 'url' => 'https://EXAMPLE.org//parent/child' ],
		'expected' => [ 'row_url' => 'http://example.org/parent/child', 'reason' => '' ],
	],
	'testShouldStripTheSubfolderHomePath'             => [
		'config'   => [
			'home'     => 'http://example.org/blog',
			'site_url' => 'http://example.org/blog',
			'url'      => 'http://example.org/blog/hello-world/',
		],
		'expected' => [ 'row_url' => 'http://example.org/blog/hello-world', 'reason' => '' ],
	],
	'testShouldGiveTheSubfolderHome'                  => [
		'config'   => [
			'home'     => 'http://example.org/blog',
			'site_url' => 'http://example.org/blog',
			'url'      => 'http://example.org/blog/',
		],
		'expected' => [ 'row_url' => 'http://example.org/blog', 'reason' => '' ],
	],
	'testShouldRefuseAPathOutsideTheSubfolder'        => [
		'config'   => [
			'home'     => 'http://example.org/blog',
			'site_url' => 'http://example.org/blog',
			'url'      => 'http://example.org/blogger/page/',
		],
		'expected' => [ 'row_url' => '', 'reason' => 'foreign_host' ],
	],
	'testShouldStripTheMultisiteSubDirectory'         => [
		'config'   => [
			'home'     => 'http://example.org/site2',
			'site_url' => 'http://example.org/site2',
			'url'      => 'http://example.org/site2/about/',
		],
		'expected' => [ 'row_url' => 'http://example.org/site2/about', 'reason' => '' ],
	],
	'testShouldRefuseTheMainSiteFromASubDirectory'    => [
		'config'   => [
			'home'     => 'http://example.org/site2',
			'site_url' => 'http://example.org/site2',
			'url'      => 'http://example.org/about/',
		],
		'expected' => [ 'row_url' => '', 'reason' => 'foreign_host' ],
	],
	'testShouldEncodeANonAsciiSlug'                   => [
		'config'   => [ 'url' => 'http://example.org/café/' ],
		'expected' => [ 'row_url' => 'http://example.org/caf%C3%A9', 'reason' => '' ],
	],
	'testShouldUppercaseALowercaseEscape'             => [
		'config'   => [ 'url' => 'http://example.org/caf%c3%a9/' ],
		'expected' => [ 'row_url' => 'http://example.org/caf%C3%A9', 'reason' => '' ],
	],
	'testShouldKeepAnEncodedSlug'                     => [
		'config'   => [ 'url' => 'http://example.org/%D0%BF%D1%80%D0%B8%D0%B2%D0%B5%D1%82/' ],
		'expected' => [ 'row_url' => 'http://example.org/%D0%BF%D1%80%D0%B8%D0%B2%D0%B5%D1%82', 'reason' => '' ],
	],
	'testShouldEncodeASpace'                          => [
		'config'   => [ 'url' => 'http://example.org/my page/' ],
		'expected' => [ 'row_url' => 'http://example.org/my%20page', 'reason' => '' ],
	],
	'testShouldAcceptTheHomeWithPlainPermalinks'      => [
		'config'   => [
			'using_permalinks' => false,
			'url'              => 'http://example.org',
		],
		'expected' => [ 'row_url' => 'http://example.org', 'reason' => '' ],
	],
	'testShouldRefuseAPageWithPlainPermalinks'        => [
		'config'   => [
			'using_permalinks' => false,
			'url'              => 'http://example.org/sample-page/',
		],
		'expected' => [ 'row_url' => '', 'reason' => 'plain_permalinks' ],
	],
];
