<?php

return [
	'testShouldRejectAnAddressOfTheList'                  => [
		'config'   => [
			'pattern' => '/about/?|/cart/?|/checkout/?(.*)',
			'url'     => 'https://example.com/about/',
		],
		'expected' => true,
	],
	'testShouldRejectTheAddressWithoutItsTrailingSlash'   => [
		'config'   => [
			'pattern' => '/about/?|/cart/?|/checkout/?(.*)',
			'url'     => 'https://example.com/about',
		],
		'expected' => true,
	],
	'testShouldRejectWhatAWildcardCovers'                 => [
		'config'   => [
			'pattern' => '/about/?|/cart/?|/checkout/?(.*)',
			'url'     => 'https://example.com/checkout/order-received/5/',
		],
		'expected' => true,
	],
	'testShouldNotRejectAPageBelowAnAddressOfTheList'     => [
		'config'   => [
			'pattern' => '/about/?|/cart/?|/checkout/?(.*)',
			'url'     => 'https://example.com/about/team/',
		],
		'expected' => false,
	],
	'testShouldNotRejectAPageHoldingAnAddressOfTheList'   => [
		'config'   => [
			'pattern' => '/about/?|/cart/?|/checkout/?(.*)',
			'url'     => 'https://example.com/my-about/',
		],
		'expected' => false,
	],
	'testShouldIgnoreTheCase'                             => [
		'config'   => [
			'pattern' => '/about/?|/cart/?|/checkout/?(.*)',
			'url'     => 'https://example.com/ABOUT/',
		],
		'expected' => true,
	],
	'testShouldMatchThePathOnlyAndIgnoreTheQueryString'   => [
		'config'   => [
			'pattern' => '/about/?|/cart/?|/checkout/?(.*)',
			'url'     => 'https://example.com/about/?utm_source=a',
		],
		'expected' => true,
	],
	'testShouldNotRejectAPlainPermalinkPage'              => [
		'config'   => [
			'pattern' => '/about/?|/cart/?|/checkout/?(.*)',
			'url'     => 'https://example.com/?page_id=20',
		],
		'expected' => false,
	],
	'testShouldMatchAnEncodedPathAsItIs'                  => [
		'config'   => [
			'pattern' => '/caf%C3%A9/',
			'url'     => 'https://example.com/caf%C3%A9/',
		],
		'expected' => true,
	],
	'testShouldNotMatchADecodedPathToAnEncodedPattern'    => [
		'config'   => [
			'pattern' => '/caf%C3%A9/',
			'url'     => 'https://example.com/café/',
		],
		'expected' => false,
	],
	'testShouldRejectNothingWhenTheListIsEmpty'           => [
		'config'   => [
			'pattern' => '',
			'url'     => 'https://example.com/about/',
		],
		'expected' => false,
	],
	'testShouldRejectNothingWhenThePatternDoesNotCompile' => [
		'config'   => [
			'pattern' => '/cart/?|/(about',
			'url'     => 'https://example.com/cart/',
		],
		'expected' => false,
	],
	'testShouldRejectAnAddressOfASubdirectoryInstall'     => [
		'config'   => [
			'pattern' => '/sub(/cart/?|/checkout/?(.*))',
			'url'     => 'https://example.com/sub/cart/',
		],
		'expected' => true,
	],
	'testShouldNotRejectTheSameAddressOutsideTheSubdirectory' => [
		'config'   => [
			'pattern' => '/sub(/cart/?|/checkout/?(.*))',
			'url'     => 'https://example.com/cart/',
		],
		'expected' => false,
	],
];
