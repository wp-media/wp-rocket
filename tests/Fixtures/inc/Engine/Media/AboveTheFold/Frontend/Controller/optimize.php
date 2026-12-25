<?php

return [
	'testShouldReturnEarlyWhenNoLcp'             => [
		'config'   => [
			'has_lcp' => false,
			'lcp'     => '',
		],
		'html'     => '<html><head></head><body></body></html>',
		'expected' => '<html><head></head><body></body></html>',
	],
	'testShouldAddFetchpriorityWhenPregReplaceCallbackSucceeds' => [
		'config'   => [
			'has_lcp' => true,
			'lcp'     => json_encode(
				(object) [
					'type' => 'img',
					'src'  => 'image.jpg',
				]
			),
		],
		'html'     => '<html><head><title>Test</title></head><body><img src="image.jpg" alt="test"></body></html>',
		'expected' => '<html><head><title>Test</title><link rel="preload" data-rocket-preload as="image" href="image.jpg" fetchpriority="high"></head><body><img fetchpriority="high" src="image.jpg" alt="test"></body></html>',
	],
	'testShouldNotPreloadLcpFromHostThePageDoesNotUse' => [
		'config'   => [
			'has_lcp'  => true,
			'lcp'      => json_encode(
				(object) [
					'type' => 'img',
					'src'  => 'https://attacker.example/lcp.jpg',
				]
			),
			'lcp_urls' => [ 'https://attacker.example/lcp.jpg' ],
			'allowed'  => false,
		],
		'html'     => '<html><head><title>Test</title></head><body><img src="image.jpg" alt="test"></body></html>',
		'expected' => '<html><head><title>Test</title></head><body><img src="image.jpg" alt="test"></body></html>',
	],
	'testShouldCheckEverySrcsetCandidate' => [
		'config'   => [
			'has_lcp'  => true,
			'lcp'      => json_encode(
				(object) [
					'type'   => 'img-srcset',
					'src'    => 'https://example.org/a.jpg',
					'srcset' => 'https://example.org/a.jpg 1x, https://attacker.example/b,w_200.jpg 2x',
					'sizes'  => '100vw',
				]
			),
			'lcp_urls' => [ 'https://example.org/a.jpg', 'https://example.org/a.jpg', 'https://attacker.example/b', 'w_200.jpg' ],
			'allowed'  => false,
		],
		'html'     => '<html><head><title>Test</title></head><body><img src="https://example.org/a.jpg" alt="test"></body></html>',
		'expected' => '<html><head><title>Test</title></head><body><img src="https://example.org/a.jpg" alt="test"></body></html>',
	],
	'testShouldCheckPictureSources' => [
		'config'   => [
			'has_lcp'  => true,
			'lcp'      => json_encode(
				(object) [
					'type'    => 'picture',
					'src'     => 'https://example.org/fallback.jpg',
					'sources' => [
						(object) [
							'srcset' => 'https://cdn.example.org/a.webp 1x, https://cdn.example.org/a2.webp 2x',
							'media'  => '(min-width: 800px)',
							'type'   => 'image/webp',
						],
						(object) [
							'srcset' => 'https://cdn.example.org/b.webp',
							'media'  => '(max-width: 799px)',
							'type'   => 'image/webp',
						],
					],
				]
			),
			'lcp_urls' => [ 'https://example.org/fallback.jpg', 'https://cdn.example.org/b.webp', 'https://cdn.example.org/a.webp', 'https://cdn.example.org/a2.webp' ],
			'allowed'  => false,
		],
		'html'     => '<html><head><title>Test</title></head><body></body></html>',
		'expected' => '<html><head><title>Test</title></head><body></body></html>',
	],
	'testShouldCheckBackgroundImageSetCandidates' => [
		'config'   => [
			'has_lcp'  => true,
			'lcp'      => json_encode(
				(object) [
					'type'   => 'bg-img-set',
					'bg_set' => [
						(object) [ 'src' => 'https://example.org/bg.jpg 1x' ],
						(object) [ 'src' => 'https://attacker.example/bg2.jpg 2x' ],
					],
				]
			),
			'lcp_urls' => [ 'https://example.org/bg.jpg', 'https://attacker.example/bg2.jpg' ],
			'allowed'  => false,
		],
		'html'     => '<html><head><title>Test</title></head><body></body></html>',
		'expected' => '<html><head><title>Test</title></head><body></body></html>',
	],
	'testShouldCheckBackgroundImagesWhole' => [
		'config'   => [
			'has_lcp'  => true,
			'lcp'      => json_encode(
				(object) [
					'type'   => 'bg-img',
					'bg_set' => [
						(object) [ 'src' => 'https://example.org/bg.jpg' ],
						(object) [ 'src' => "/\t/attacker.example/bg2.jpg" ],
					],
				]
			),
			'lcp_urls' => [ 'https://example.org/bg.jpg', "/\t/attacker.example/bg2.jpg" ],
			'allowed'  => false,
		],
		'html'     => '<html><head><title>Test</title></head><body></body></html>',
		'expected' => '<html><head><title>Test</title></head><body></body></html>',
	],
	'testShouldCheckSrcWholeWhenItContainsWhitespace' => [
		'config'   => [
			'has_lcp'  => true,
			'lcp'      => json_encode(
				(object) [
					'type' => 'img',
					'src'  => "/\t/attacker.example/x.jpg",
				]
			),
			'lcp_urls' => [ "/\t/attacker.example/x.jpg" ],
			'allowed'  => false,
		],
		'html'     => '<html><head><title>Test</title></head><body><img src="image.jpg" alt="test"></body></html>',
		'expected' => '<html><head><title>Test</title></head><body><img src="image.jpg" alt="test"></body></html>',
	],
	'testShouldSplitDescriptorGluedToNextCandidate' => [
		'config'   => [
			'has_lcp'  => true,
			'lcp'      => json_encode(
				(object) [
					'type'   => 'img-srcset',
					'src'    => 'https://example.org/a.png',
					'srcset' => 'https://example.org/a.png 1x,//attacker.example/b.png 2x',
					'sizes'  => '100vw',
				]
			),
			'lcp_urls' => [ 'https://example.org/a.png', 'https://example.org/a.png', '//attacker.example/b.png' ],
			'allowed'  => false,
		],
		'html'     => '<html><head><title>Test</title></head><body></body></html>',
		'expected' => '<html><head><title>Test</title></head><body></body></html>',
	],
	'testShouldOmitImagesizesWhenSizesIsEmpty'   => [
		'config'   => [
			'has_lcp' => true,
			'lcp'     => json_encode(
				(object) [
					'type'   => 'img-srcset',
					'src'    => 'image.jpg',
					'srcset' => 'image.jpg 1x, image-2x.jpg 2x',
					'sizes'  => '',
				]
			),
		],
		'html'     => '<html><head><title>Test</title></head><body><img src="image.jpg" alt="test"></body></html>',
		'expected' => '<html><head><title>Test</title><link rel="preload" data-rocket-preload as="image" href="image.jpg" imagesrcset="image.jpg 1x, image-2x.jpg 2x" fetchpriority="high"></head><body><img fetchpriority="high" src="image.jpg" alt="test"></body></html>',
	],
	'testShouldOmitImagesizesWhenSizesIsMissing' => [
		'config'   => [
			'has_lcp' => true,
			'lcp'     => json_encode(
				(object) [
					'type'   => 'img-srcset',
					'src'    => 'image.jpg',
					'srcset' => 'image.jpg 1x, image-2x.jpg 2x',
				]
			),
		],
		'html'     => '<html><head><title>Test</title></head><body><img src="image.jpg" alt="test"></body></html>',
		'expected' => '<html><head><title>Test</title><link rel="preload" data-rocket-preload as="image" href="image.jpg" imagesrcset="image.jpg 1x, image-2x.jpg 2x" fetchpriority="high"></head><body><img fetchpriority="high" src="image.jpg" alt="test"></body></html>',
	],
	'testShouldKeepImagesizesWhenSizesHasValue'  => [
		'config'   => [
			'has_lcp' => true,
			'lcp'     => json_encode(
				(object) [
					'type'   => 'img-srcset',
					'src'    => 'image.jpg',
					'srcset' => 'image.jpg 1x, image-2x.jpg 2x',
					'sizes'  => '50vw',
				]
			),
		],
		'html'     => '<html><head><title>Test</title></head><body><img src="image.jpg" alt="test"></body></html>',
		'expected' => '<html><head><title>Test</title><link rel="preload" data-rocket-preload as="image" href="image.jpg" imagesrcset="image.jpg 1x, image-2x.jpg 2x" imagesizes="50vw" fetchpriority="high"></head><body><img fetchpriority="high" src="image.jpg" alt="test"></body></html>',
	],
];
