<?php

$refused = static function ( $reason ) {
	return [ 'url' => '', 'reason' => $reason ];
};

$row = static function ( $url ) {
	return [ 'url' => $url, 'reason' => '' ];
};

return [
	'testShouldResolveAPage'                       => [
		'config'   => [ 'url' => ' http://example.org/sample-page/ ' ],
		'expected' => $row( 'http://example.org/sample-page' ),
	],
	'testShouldResolveTheHomeWithoutPath'          => [
		'config'   => [ 'url' => 'https://example.org' ],
		'expected' => $row( 'http://example.org' ),
	],
	'testShouldRefuseANonUrl'                      => [
		'config'   => [ 'url' => 'not a url' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseAnotherScheme'                => [
		'config'   => [ 'url' => 'ftp://example.org/page/' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseAQueryString'                 => [
		'config'   => [ 'url' => 'http://example.org/page/?a=1' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseAFragment'                    => [
		'config'   => [ 'url' => 'http://example.org/page/#top' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseCredentials'                  => [
		'config'   => [ 'url' => 'http://user@example.org/page/' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseAnotherHost'                  => [
		'config'   => [ 'url' => 'http://other.org/page/' ],
		'expected' => $refused( 'foreign_host' ),
	],
	'testShouldRefuseTheAdmin'                     => [
		'config'   => [ 'url' => 'http://example.org/wp-admin/options.php' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseAPathOutsideTheHomePath'      => [
		'config'   => [
			'home'     => 'http://example.org/blog',
			'site_url' => 'http://example.org/blog',
			'url'      => 'http://example.org/blogger/page/',
		],
		'expected' => $refused( 'foreign_host' ),
	],
	'testShouldStripTheHomePath'                   => [
		'config'   => [
			'home'     => 'http://example.org/blog',
			'site_url' => 'http://example.org/blog',
			'url'      => 'http://example.org/blog/hello-world/',
		],
		'expected' => $row( 'http://example.org/blog/hello-world' ),
	],
	'testShouldRefuseAPageWithPlainPermalinks'     => [
		'config'   => [
			'using_permalinks' => false,
			'url'              => 'http://example.org/sample-page/',
		],
		'expected' => $refused( 'plain_permalinks' ),
	],
	'testShouldRefuseADotDotSegmentReachingTheAdmin' => [
		'config'   => [ 'url' => 'http://example.org/a/../wp-admin/' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseADotSegment'                  => [
		'config'   => [ 'url' => 'http://example.org/./page/' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseATrailingDotDotSegment'       => [
		'config'   => [ 'url' => 'http://example.org/page/..' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseAnEncodedDotDotSegment'       => [
		'config'   => [ 'url' => 'http://example.org/a/%2e%2e/wp-admin/' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseAnUppercaseEncodedDotSegment' => [
		'config'   => [ 'url' => 'http://example.org/a/%2E/b/' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseAMixedEncodedDotDotSegment'   => [
		'config'   => [ 'url' => 'http://example.org/a/.%2E/b/' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldAcceptDotsInsideASegment'           => [
		'config'   => [ 'url' => 'http://example.org/..my.page../' ],
		'expected' => $row( 'http://example.org/..my.page..' ),
	],
	'testShouldRefuseTheLoginPage'                 => [
		'config'   => [ 'url' => 'http://example.org/wp-login.php' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseTheLoginPageOfASubdirectoryCore' => [
		'config'   => [ 'url' => 'http://example.org/wp/WP-LOGIN.PHP' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseXmlRpc'                       => [
		'config'   => [ 'url' => 'http://example.org/xmlrpc.php' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseTheRestApi'                   => [
		'config'   => [ 'url' => 'http://example.org/wp-json/wp/v2/posts/' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseTheRestApiRoot'               => [
		'config'   => [ 'url' => 'http://example.org/wp-json' ],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldRefuseTheRestApiUnderTheHomePath'   => [
		'config'   => [
			'home'     => 'http://example.org/blog',
			'site_url' => 'http://example.org/blog',
			'url'      => 'http://example.org/blog/wp-json/',
		],
		'expected' => $refused( 'invalid_url' ),
	],
	'testShouldAcceptAPageStartingLikeTheRestPrefix' => [
		'config'   => [ 'url' => 'http://example.org/wp-jsonish/' ],
		'expected' => $row( 'http://example.org/wp-jsonish' ),
	],
	'testShouldAcceptAPageNamedLikeALoginSlug'     => [
		'config'   => [ 'url' => 'http://example.org/wp-login/' ],
		'expected' => $row( 'http://example.org/wp-login' ),
	],
];
