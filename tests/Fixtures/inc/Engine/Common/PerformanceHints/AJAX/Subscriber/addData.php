<?php
$long_array = [
	(object) [
		'type' => 'img',
		'label' => 'lcp',
		'src'   => 'http://example.org/lcp.jpg',
	],
];
$long_array_2 = [
	(object) [
		'type' => 'img',
		'src'   => 'http://example.org/lcp.jpg',
	],
];
for ( $i = 1; $i <= 50; $i++ ) {
	$long_array[] = (object) [
		'label' => 'above-the-fold',
		'type'  => 'img',
		'src'   => 'http://example.org/above-the-fold-' . $i . '.jpg',
	];
	$long_array_2[] = (object) [
		'type' => 'img',
		'src'   => 'http://example.org/above-the-fold-' . $i . '.jpg',
	];
}


/**
 * Builds a case posting beacon results and checking what is stored for the page.
 *
 * @param string $page     Page URL.
 * @param array  $images   Images sent by the beacon.
 * @param string $lcp      Expected stored LCP value.
 * @param string $viewport Expected stored above the fold value.
 *
 * @return array
 */
$stored_case = function ( string $page, array $images, string $lcp, string $viewport = '[]' ) {
	return [
		'config'   => [
			'filter'    => true,
			'url'       => $page,
			'is_mobile' => false,
			'images'    => '',
			'results'   => wp_json_encode( [ 'lcp' => $images ] ),
		],
		'expected' => [
			'stored' => [
				'lcp'      => $lcp,
				'viewport' => $viewport,
			],
		],
	];
};

return [
	'testShouldBailWhenNotAllowed' => [
		'config'   => [
			'filter'    => false,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'images'    => json_encode( [] ),
		],
		'expected' => [
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'lcp'           => json_encode( [] ),
				'viewport'      => json_encode( [] ),
				'last_accessed' => '2024-01-01 00:00:00',
			],
			'result'  => false,
			'message' => 'not allowed',
		],
	],
	'testShouldAddItemToDB' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'images'    => json_encode(
				[
					(object) [
						'label' => 'lcp',
						'type'  => 'img',
						'src'   => 'http://example.org/lcp.jpg',
					],
					(object) [
						'label' => 'above-the-fold',
						'type'  => 'img',
						'src'   => 'http://example.org/above-the-fold.jpg',
					],
				]
			),
		],
		'expected' => [
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'lcp'           => json_encode( [
					(object) [
						'type' => 'img',
						'src'  => 'http://example.org/lcp.jpg',
					],
				] ),
				'viewport'      => json_encode( [
					(object) [
						'type' => 'img',
						'src'  => 'http://example.org/above-the-fold.jpg',
					],
				] ),
				'last_accessed' => '2024-01-01 00:00:00',
			],
			'result'  => true,
		],
	],
	'testShouldAddItemToDBWhenMobile' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => true,
			'images'    => json_encode(
				[
					(object) [
						'label' => 'lcp',
						'type'  => 'img',
						'src'   => 'http://example.org/lcp.jpg',
					],
					(object) [
						'label' => 'above-the-fold',
						'type'  => 'img',
						'src'   => 'http://example.org/above-the-fold.jpg',
					],
				]
			),
		],
		'expected' => [
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => true,
				'status'        => 'completed',
				'lcp'           => json_encode( [
					(object) [
						'type' => 'img',
						'src'  => 'http://example.org/lcp.jpg',
					],
				] ),
				'viewport'      => json_encode( [
					(object) [
						'type' => 'img',
						'src'  => 'http://example.org/above-the-fold.jpg',
					],
				] ),
				'last_accessed' => '2024-01-01 00:00:00',
			],
			'result'  => true,
		],
	],
	'testShouldSanitizeLCPAndATF' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'images'    => json_encode(
				[
					(object) [
						'label' => 'lcp',
						'type'  => 'img',
						'src'   => 'http://example.org/lcp.jpg<script>alert("Test XSS");</script>',
					],
					(object) [
						'label' => 'above-the-fold',
						'type'  => 'img',
						'src'   => 'http://example.org/above-the-fold.jpg<script>alert("Test XSS");</script>',
					],
				]
			),
		],
		'expected' => [
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'lcp'           => json_encode(
					(object) [
						'type' => 'img',
						'src'  => 'http://example.org/lcp.jpgalert("Test XSS");',
					],
				),
				'viewport'      => json_encode( [
					(object) [
						'type' => 'img',
						'src'  => 'http://example.org/above-the-fold.jpgalert("Test XSS");',
					],
				] ),
				'last_accessed' => '2024-01-01 00:00:00',
			],
			'result'  => true,
			'message' => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'lcp'           => json_encode(
					(object) [
						'type' => 'img',
						'src'  => 'http://example.org/lcp.jpgalert("Test XSS");',
					],
				),
				'viewport'      => json_encode( [
					(object) [
						'type' => 'img',
						'src'  => 'http://example.org/above-the-fold.jpgalert("Test XSS");',
					],
				] ),
				'last_accessed' => '2024-01-01 00:00:00',
			],
		],
	],
	'testShouldAddLongItemToDB' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'images'    => json_encode(
				$long_array
			),
		],
		'expected' => [
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'lcp'           => json_encode( $long_array_2[0] ),
				'viewport'      => json_encode( array_slice( $long_array_2, 1, 20 ) ),
				'last_accessed' => '2024-01-01 00:00:00',
			],
			'result'  => true,
			'message' => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'lcp'           => json_encode( $long_array_2[0] ),
				'viewport'      => json_encode( array_slice( $long_array_2, 1, 20 ) ),
				'last_accessed' => '2024-01-01 00:00:00',
			],
		],
	],
	'testShouldNotAddItemToDBWhenNoData' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'http://example.org',
			'is_mobile' => false,
			'images'    => '',
		],
		'expected' => [
			'item'    => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'lcp'           => 'not found',
				'viewport'      => '[]',
				'last_accessed' => '2024-01-01 00:00:00',
			],
			'result'  => true,
			'message' => [
				'url'           => 'http://example.org',
				'is_mobile'     => false,
				'status'        => 'completed',
				'lcp'           => 'not found',
				'viewport'      => '[]',
				'last_accessed' => '2024-01-01 00:00:00',
			],
		],
	],
	'testShouldRejectPageOnAnotherHost' => [
		'config'   => [
			'filter'    => true,
			'url'       => 'https://attacker.example/page',
			'is_mobile' => false,
			'images'    => json_encode(
				[
					(object) [
						'label' => 'lcp',
						'type'  => 'img',
						'src'   => 'https://attacker.example/lcp.jpg',
					],
				]
			),
		],
		'expected' => [
			'error' => 'not allowed',
		],
	],
	'testShouldDropFontsApiAndEmptyBgImageEntries' => $stored_case(
		'http://example.org/beacon-bg-non-image',
		[
			[
				'label'  => 'lcp',
				'type'   => 'bg-img',
				'src'    => '',
				'bg_set' => [
					[ 'src' => 'https://fonts.googleapis.com/css2?family=Roboto' ],
					[ 'src' => 'http://example.org/wp-content/uploads/script.php' ],
					[],
				],
			],
		],
		wp_json_encode(
			(object) [
				'type'   => 'bg-img',
				// Background images aren't filtered by extension: PHP image endpoints are valid.
				'bg_set' => [ (object) [ 'src' => 'http://example.org/wp-content/uploads/script.php' ] ],
				'src'    => '',
			]
		)
	),
	'testShouldStoreNothingWhenSanitizingCompletesAReference' => $stored_case(
		'http://example.org/beacon-reference',
		[
			[
				'label'  => 'lcp',
				'type'   => 'bg-img',
				'src'    => '',
				'bg_set' => [
					[ 'src' => 'http://example.org/wp-content/uploads/a.jpg?x=&q{}uot;' ],
				],
			],
		],
		'not found'
	),
	'testShouldStoreNothingForUnknownTypeOrNonObjectItems' => $stored_case(
		'http://example.org/beacon-unknown',
		[
			[
				'label' => 'lcp',
				'type'  => 'script',
				'src'   => 'http://example.org/wp-content/uploads/a.jpg',
			],
			'not-an-object',
			[
				'label' => 'above-the-fold',
				'type'  => 'img',
				'src'   => '',
			],
		],
		'not found'
	),
	'testShouldDropSingleCandidatePictureSourceWithoutImageExtension' => $stored_case(
		'http://example.org/beacon-picture',
		[
			[
				'label'   => 'lcp',
				'type'    => 'picture',
				'src'     => 'http://example.org/wp-content/uploads/picture.jpg',
				'sources' => [
					[ 'srcset' => 'http://example.org/wp-content/uploads/source.php', 'type' => 'image/jpeg' ],
					[ 'srcset' => 'http://example.org/wp-content/uploads/source.webp', 'type' => 'image/webp' ],
				],
			],
		],
		wp_json_encode(
			(object) [
				'type'    => 'picture',
				'src'     => 'http://example.org/wp-content/uploads/picture.jpg',
				'sources' => [
					[
						'srcset' => 'http://example.org/wp-content/uploads/source.webp',
						'media'  => '',
						'type'   => 'image/webp',
						'sizes'  => '',
					],
				],
			]
		)
	),
	'testShouldStoreValidBgImageAndRelativeImage' => $stored_case(
		'http://example.org/beacon-valid',
		[
			[
				'label'  => 'lcp',
				'type'   => 'bg-img',
				'src'    => '',
				'bg_set' => [
					[ 'src' => 'http://example.org/wp-content/uploads/bg.jpg' ],
				],
			],
			[
				'label' => 'above-the-fold',
				'type'  => 'img',
				'src'   => 'wp-content/uploads/a b.png',
			],
		],
		wp_json_encode(
			(object) [
				'type'   => 'bg-img',
				'bg_set' => [ (object) [ 'src' => 'http://example.org/wp-content/uploads/bg.jpg' ] ],
				'src'    => '',
			]
		),
		wp_json_encode(
			[
				(object) [
					'type' => 'img',
					'src'  => 'wp-content/uploads/a%20b.png',
				],
			]
		)
	),
];
