<?php

return [
	'testShouldReturnEarlyWhenNoLcp' => [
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
	'testShouldOmitImagesizesForASrcsetOfDensityDescriptors' => [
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
		'html'     => '<html><head><title>Test</title></head><body><img src="image.jpg" srcset="image.jpg 1x, image-2x.jpg 2x" alt="test"></body></html>',
		'expected' => '<html><head><title>Test</title><link rel="preload" data-rocket-preload as="image" href="image.jpg" imagesrcset="image.jpg 1x, image-2x.jpg 2x" fetchpriority="high"></head><body><img fetchpriority="high" src="image.jpg" srcset="image.jpg 1x, image-2x.jpg 2x" alt="test"></body></html>',
	],
	'testShouldKeepImagesizesForASrcsetOfWidthDescriptors' => [
		'config'   => [
			'has_lcp' => true,
			'lcp'     => json_encode(
				(object) [
					'type'   => 'img-srcset',
					'src'    => 'image.jpg',
					'srcset' => 'image-400.jpg 400w, image-800.jpg 800w',
					'sizes'  => '50vw',
				]
			),
		],
		'html'     => '<html><head><title>Test</title></head><body><img src="image.jpg" srcset="image-400.jpg 400w, image-800.jpg 800w" sizes="50vw" alt="test"></body></html>',
		'expected' => '<html><head><title>Test</title><link rel="preload" data-rocket-preload as="image" href="image.jpg" imagesrcset="image-400.jpg 400w, image-800.jpg 800w" imagesizes="50vw" fetchpriority="high"></head><body><img fetchpriority="high" src="image.jpg" srcset="image-400.jpg 400w, image-800.jpg 800w" sizes="50vw" alt="test"></body></html>',
	],
];
