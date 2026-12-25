<?php

return [
	'testShouldReturnSameWhenFeatureDisabled' => [
		'config'     => [
			'filter'                  => false,
			'wp'                      => (object) [
				'request' => '',
			],
			'url'                     => 'http://example.org',
			'is_mobile'               => false,
			'row'                     => (object) [
				'lcp'      => '',
				'viewport' => '',
			],
			'cache_mobile'            => 0,
			'do_caching_mobile_files' => 0,
			'wp_is_mobile'            => false,
		],
		'exclusions' => [
			'foo',
		],
		'expected'   => [
			'foo',
		],
	],
	'testShouldReturnSameWhenEmptyRow' => [
		'config'     => [
			'filter'                  => true,
			'wp'                      => (object) [
				'request' => '',
			],
			'url'                     => 'http://example.org',
			'is_mobile'               => false,
			'row'                     => false,
			'cache_mobile'            => 0,
			'do_caching_mobile_files' => 0,
			'wp_is_mobile'            => false,
		],
		'exclusions' => [
			'foo',
		],
		'expected'   => [
			'foo',
		],
	],
	'testShouldReturnUpdatedWhenRowExists' => [
		'config'     => [
			'filter'                  => true,
			'wp'                      => (object) [
				'request' => '',
			],
			'url'                     => 'http://example.org',
			'is_mobile'               => false,
			'row'                     => (object) [
				'lcp'      => json_encode( (object) [
					'type' => 'img',
					'src'  => 'https://example.com/bar.jpg',
				] ),
				'viewport' => json_encode( [
					0 => (object) [
						'type' => 'img',
						'src'  => 'https://example.com/foobar.jpg',
					],
				] ),
			],
			'cache_mobile'            => 0,
			'do_caching_mobile_files' => 0,
			'wp_is_mobile'            => false,
		],
		'exclusions' => [
			'foo',
		],
		'expected'   => [
			'foo',
			'bar.jpg',
			'foobar.jpg',
		],
	],
	'testShouldReturnEmptyStringWhenUrlNotValid' => [
		'config'     => [
			'filter'                  => true,
			'wp'                      => (object) [
				'request' => '',
			],
			'url'                     => 'http://example.org',
			'is_mobile'               => false,
			'row'                     => (object) [
				'lcp'      => json_encode( (object) [
					'type' => 'img',
					'src'  => ':',
				] ),
				'viewport' => json_encode( [
					0 => (object) [
						'type' => 'img',
						'src'  => 'https://example.com/foobar.jpg',
					],
				] ),
			],
			'cache_mobile'            => 0,
			'do_caching_mobile_files' => 0,
			'wp_is_mobile'            => false,
		],
		'exclusions' => [
			'foo',
		],
		'expected'   => [
			'foo',
			'foobar.jpg',
		],
	],
	'testShouldReturnEmptyLcpNotValid' => [
		'config'     => [
			'filter'                  => true,
			'wp'                      => (object) [
				'request' => '',
			],
			'url'                     => 'http://example.org',
			'is_mobile'               => false,
			'row'                     => (object) [
				'lcp'      => '[]',
				'viewport' => json_encode( [
					0 => (object) [
						'type' => 'img',
						'src'  => 'https://example.com/foobar.jpg',
					],
				] ),
			],
			'cache_mobile'            => 0,
			'do_caching_mobile_files' => 0,
			'wp_is_mobile'            => false,
		],
		'exclusions' => [
			'foo',
		],
		'expected'   => [
			'foo',
			'foobar.jpg',
		],
	],
	'testShouldReturnEmptyLcpNotValid2' => [
		'config'     => [
			'filter'                  => true,
			'wp'                      => (object) [
				'request' => '',
			],
			'url'                     => 'http://example.org',
			'is_mobile'               => false,
			'row'                     => (object) [
				'lcp'      => 'null',
				'viewport' => json_encode( [
					0 => (object) [
						'type' => 'img',
						'src'  => 'https://example.com/foobar.jpg',
					],
				] ),
			],
			'cache_mobile'            => 0,
			'do_caching_mobile_files' => 0,
			'wp_is_mobile'            => false,
		],
		'exclusions' => [
			'foo',
		],
		'expected'   => [
			'foo',
			'foobar.jpg',
		],
	],
	'testShouldReturnEmptyLcpNotValid3' => [
		'config'     => [
			'filter'                  => true,
			'wp'                      => (object) [
				'request' => '',
			],
			'url'                     => 'http://example.org',
			'is_mobile'               => false,
			'row'                     => (object) [
				'lcp'      => '{}',
				'viewport' => json_encode( [
					0 => (object) [
						'type' => 'img',
						'src'  => 'https://example.com/foobar.jpg',
					],
				] ),
			],
			'cache_mobile'            => 0,
			'do_caching_mobile_files' => 0,
			'wp_is_mobile'            => false,
		],
		'exclusions' => [
			'foo',
		],
		'expected'   => [
			'foo',
			'foobar.jpg',
		],
	],
	'testShouldIgnoreBackgroundImagesWithoutBgSet' => [
		'config'     => [
			'filter'                  => true,
			'wp'                      => (object) [
				'request' => '',
			],
			'url'                     => 'http://example.org',
			'is_mobile'               => false,
			'row'                     => (object) [
				'lcp'      => json_encode( (object) [
					'type' => 'bg-img',
					'src'  => '',
				] ),
				'viewport' => json_encode( [
					0 => (object) [
						'type' => 'bg-img-set',
						'src'  => '',
					],
				] ),
			],
			'cache_mobile'            => 0,
			'do_caching_mobile_files' => 0,
			'wp_is_mobile'            => false,
		],
		'exclusions' => [
			'foo',
		],
		'expected'   => [
			'foo',
		],
	],
];
