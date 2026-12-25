<?php

$allowed  = [ 'allowed' => true ];
$rejected = [ 'allowed' => false ];

return [
	'testShouldProcessPageOnHomeHost'                     => [
		'config'   => [
			'url' => 'http://example.org/blog',
		],
		'expected' => $allowed,
	],
	'testShouldProcessHomePage'                           => [
		'config'   => [
			'url' => 'http://example.org',
		],
		'expected' => $allowed,
	],
	'testShouldProcessHttpsAndUppercaseHost'              => [
		'config'   => [
			'url' => 'HTTPS://EXAMPLE.ORG/blog',
		],
		'expected' => $allowed,
	],
	'testShouldProcessPageWithPortOnHomeHost'             => [
		'config'   => [
			'home_url' => 'http://example.org:8888',
			'site_url' => 'http://example.org:8888',
			'url'      => 'http://example.org:8888/blog',
		],
		'expected' => $allowed,
	],
	'testShouldProcessPageOnSiteUrlHost'                  => [
		'config'   => [
			'home_url' => 'https://www.example.org',
			'site_url' => 'https://example.org',
			'url'      => 'https://example.org/page',
		],
		'expected' => $allowed,
	],
	'testShouldProcessPageOnLanguageDomain'               => [
		'config'   => [
			'i18n_hosts' => [ 'example.fr', null ],
			'url'        => 'https://example.fr/page',
		],
		'expected' => $allowed,
	],
	'testShouldRejectPageOnAnotherHost'                   => [
		'config'   => [
			'url' => 'https://attacker.example/page',
		],
		'expected' => $rejected,
	],
	'testShouldRejectSubdomainOfSiteHost'                 => [
		'config'   => [
			'url' => 'https://evil.example.org/page',
		],
		'expected' => $rejected,
	],
	'testShouldRejectHostStartingWithSiteHost'            => [
		'config'   => [
			'url' => 'https://example.org.attacker.example/page',
		],
		'expected' => $rejected,
	],
	'testShouldRejectSiteHostAsUserinfo'                  => [
		'config'   => [
			'url' => 'https://example.org@attacker.example/page',
		],
		'expected' => $rejected,
	],
	'testShouldProcessPunycodeUrlForUnicodeHomeHost'      => [
		'config'   => [
			'requires_intl' => true,
			'home_url'      => 'http://münchen.example',
			'site_url'      => 'http://münchen.example',
			'url'           => 'http://xn--mnchen-3ya.example/blog',
		],
		'expected' => $allowed,
	],
	'testShouldProcessUnicodeUrlForPunycodeHomeHost'      => [
		'config'   => [
			'requires_intl' => true,
			'home_url'      => 'http://xn--mnchen-3ya.example',
			'site_url'      => 'http://xn--mnchen-3ya.example',
			'url'           => 'http://MÜNCHEN.example/blog',
		],
		'expected' => $allowed,
	],
	'testShouldRejectOtherIdnHost'                        => [
		'config'   => [
			'requires_intl' => true,
			'home_url'      => 'http://münchen.example',
			'site_url'      => 'http://münchen.example',
			'url'           => 'http://xn--bcher-kva.example/blog',
		],
		'expected' => $rejected,
	],
	'testShouldRejectPunycodeLookalikeOfHomeHost'         => [
		'config'   => [
			'requires_intl' => true,
			'home_url'      => 'http://münchen.example',
			'site_url'      => 'http://münchen.example',
			'url'           => 'http://xn--mnchen-3yb.example/blog',
		],
		'expected' => $rejected,
	],
	'testShouldRejectLanguageDomainWhenNoI18nPlugin'      => [
		'config'   => [
			'url' => 'https://example.fr/page',
		],
		'expected' => $rejected,
	],
	'testShouldRejectUrlWithoutHost'                      => [
		'config'   => [
			'url' => '/blog',
		],
		'expected' => $rejected,
	],
	'testShouldRejectProtocolRelativeUrl'                 => [
		'config'   => [
			'url' => '//example.org/blog',
		],
		'expected' => $rejected,
	],
	'testShouldRejectOtherScheme'                         => [
		'config'   => [
			'url' => 'ftp://example.org/blog',
		],
		'expected' => $rejected,
	],
	'testShouldRejectMissingUrl'                          => [
		'config'   => [],
		'expected' => $rejected,
	],
	'testShouldRejectPageUrlSentAsAnArray'                => [
		'config'   => [
			'url' => [ 'http://example.org/blog' ],
		],
		'expected' => $rejected,
	],
];
