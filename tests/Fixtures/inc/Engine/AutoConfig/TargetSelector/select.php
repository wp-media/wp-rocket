<?php

$home = 'https://example.com/';

$u = function ( $path ) {
	return 'https://example.com' . $path;
};

$target = function ( $id, $path ) use ( $u ) {
	return [
		'id'  => $id,
		'url' => $u( $path ),
	];
};

$post = function ( $date, $path, $extra = [] ) use ( $u ) {
	return array_merge(
		[
			'type' => 'post',
			'date' => $date,
			'url'  => $u( $path ),
		],
		$extra
	);
};

$page = function ( $date, $path, $extra = [] ) use ( $post ) {
	return $post( $date, $path, array_merge( [ 'type' => 'page' ], $extra ) );
};

$news = [
	'id'       => 2,
	'taxonomy' => 'category',
	'count'    => 2,
	'link'     => $u( '/category/news/' ),
];

// A plain site: two posts, the About page, and the Contact page that is newer.
$plain = [
	'posts' => [
		1  => $post( '2024-03-01', '/hello/' ),
		3  => $post( '2024-04-01', '/latest-post/' ),
		10 => $page( '2024-01-01', '/about/' ),
		11 => $page( '2024-02-01', '/contact/' ),
	],
	'terms' => [ $news ],
];

$menu_pages = [
	[
		'type'      => 'post_type',
		'object_id' => 10,
		'object'    => 'page',
	],
	[
		'type'      => 'post_type',
		'object_id' => 11,
		'object'    => 'page',
	],
];

$with_menu = function ( $items, $location = 'primary' ) use ( $plain ) {
	return array_merge(
		$plain,
		[
			'locations' => [ $location => 5 ],
			'menus'     => [ 5 => $items ],
		]
	);
};

// A shop: cart and checkout (cache-rejected), shop, a product, and a Contact page holding a Contact Form 7 form.
$woo = array_merge(
	$plain,
	[
		'constants' => [
			'WC_VERSION'    => true,
			'WPCF7_VERSION' => true,
		],
		'wc_pages'  => [
			'cart'     => 20,
			'checkout' => 21,
			'shop'     => 22,
		],
		// What WooCommerce adds to the cache-reject list.
		'reject_uri' => '/cart/?|/checkout/?(.*)',
		'posts'     => array_replace(
			$plain['posts'],
			[
				20 => $page( '2024-01-02', '/cart/' ),
				21 => $page( '2024-01-03', '/checkout/' ),
				22 => $page( '2024-01-04', '/shop/' ),
				30 => $page( '2024-01-05', '/contact/', [ 'content' => 'Write to us [contact-form-7 id="1"]' ] ),
				40 => $post( '2024-04-02', '/product/p/', [ 'type' => 'product' ] ),
			]
		),
		'locations' => [ 'primary' => 5 ],
		'menus'     => [
			5 => [
				[
					'type'      => 'post_type',
					'object_id' => 30,
					'object'    => 'page',
				],
				[
					'type'      => 'post_type',
					'object_id' => 10,
					'object'    => 'page',
				],
			],
		],
	]
);

// A form page for each supported plugin: the plugin constant, the content that holds the form.
$form_site = function ( $constants, $content ) use ( $page ) {
	return [
		'constants' => $constants,
		'posts'     => [
			10 => $page( '2024-01-01', '/about/' ),
			11 => $page( '2024-01-02', '/form/', [ 'content' => $content ] ),
		],
	];
};

// A site with $count pages of ids 100 and more, the last one (the oldest by date) holding a Contact Form 7 form: the form page is the $count-th by id.
$many_pages = function ( $count ) use ( $page ) {
	$posts = [];

	for ( $i = 1; $i < $count; $i++ ) {
		$posts[ 99 + $i ] = $page( '2024-01-01', '/p/' . $i . '/' );
	}

	$posts[ 99 + $count ] = $page( '2023-12-31', '/p/form/', [ 'content' => '[contact-form-7 id="1"]' ] );

	return [
		'constants' => [ 'WPCF7_VERSION' => true ],
		'posts'     => $posts,
	];
};

$filter_expected = [ $target( 'home', '/' ), $target( 'post', '/latest-post/' ), $target( 'page', '/contact/' ), $target( 'archive', '/category/news/' ) ];

return [
	// The four required fixtures.
	'testPlainSiteShouldGiveHomePostPageAndArchive'               => [
		'config'   => $plain,
		'expected' => [ $target( 'home', '/' ), $target( 'post', '/latest-post/' ), $target( 'page', '/contact/' ), $target( 'archive', '/category/news/' ) ],
	],
	'testPlainSiteWithAMenuShouldGiveTheFirstMenuPageAfterHome'  => [
		'config'   => $with_menu( $menu_pages ),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testWooCommerceSiteWithAFormAndAMenuShouldNeverPickTheCartOrCheckout' => [
		'config'   => $woo,
		'expected' => [
			$target( 'home', '/' ),
			$target( 'product', '/product/p/' ),
			$target( 'form', '/contact/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
		],
	],
	'testCacheRejectedPageShouldBeSkipped'                        => [
		'config'   => array_merge( $with_menu( $menu_pages ), [ 'reject_uri' => '/about/?' ] ),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/contact/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testHomepageShouldBeKeptWhenEveryPageIsCacheRejected'        => [
		'config'   => array_merge( $with_menu( $menu_pages ), [ 'reject_uri' => '/(.*)' ] ),
		'expected' => [ $target( 'home', '/' ) ],
	],
	'testInvalidCacheRejectPatternShouldBeIgnored'                => [
		'config'   => array_merge( $with_menu( $menu_pages ), [ 'reject_uri' => '/(about' ] ),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testCacheRejectedCartShouldBeSkippedWhenTheMenuLinksToItWithACustomLink' => [
		'config'   => array_merge(
			$woo,
			[
				'menus' => [
					5 => [
						[
							'type' => 'custom',
							'url'  => $u( '/cart/' ),
						],
						[
							'type'      => 'post_type',
							'object_id' => 10,
							'object'    => 'page',
						],
					],
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'product', '/product/p/' ),
			$target( 'form', '/contact/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
		],
	],
	'testCacheRejectedPagesShouldBeSkippedOnASubdirectoryInstall' => [
		'config'   => [
			'home'       => 'https://example.com/sub',
			'reject_uri' => '/sub(/cart/?|/checkout/?(.*))',
			'posts'      => [
				3 => $post( '2024-04-01', '/sub/latest-post/' ),
				4 => $page( '2024-02-01', '/sub/cart/' ),
				5 => $page( '2024-01-01', '/sub/about/' ),
			],
		],
		'expected' => [
			[
				'id'  => 'home',
				'url' => 'https://example.com/sub/',
			],
			$target( 'post', '/sub/latest-post/' ),
			$target( 'page', '/sub/about/' ),
		],
	],
	'testMalformedUserPatternShouldNotStopTheBuiltInRejectPatterns' => [
		'config'   => array_merge(
			$woo,
			[
				'reject_uri'  => '/(.*|/cart/?|/checkout/?(.*)',
				'user_reject' => [ '/(.*' ],
				'menus'       => [
					5 => [
						[
							'type'      => 'post_type',
							'object_id' => 20,
							'object'    => 'page',
						],
						[
							'type'      => 'post_type',
							'object_id' => 10,
							'object'    => 'page',
						],
					],
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'product', '/product/p/' ),
			$target( 'form', '/contact/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
		],
	],
	'testMalformedUserPatternShouldNotAlterAValidPatternHoldingIt' => [
		'config'   => array_merge(
			$woo,
			[
				// The lone "*" is malformed and is also a part of the valid "(.*)" patterns around it.
				'reject_uri'  => '/cart/?(.*)|*|/shop/(.*)',
				'user_reject' => [ '/cart/?(.*)', '*', '/shop/(.*)' ],
				'posts'       => array_replace( $woo['posts'], [ 23 => $page( '2024-01-06', '/shop/special/' ) ] ),
				'menus'       => [
					5 => [
						[
							'type'      => 'post_type',
							'object_id' => 23,
							'object'    => 'page',
						],
						[
							'type'      => 'post_type',
							'object_id' => 10,
							'object'    => 'page',
						],
					],
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'product', '/product/p/' ),
			$target( 'form', '/contact/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
		],
	],
	'testAlmostEmptySiteShouldGiveTheHomepageOnly'                => [
		'config'   => [],
		'expected' => [ $target( 'home', '/' ) ],
	],
	'testSiteWithOnePageShouldGiveHomeAndThePage'                 => [
		'config'   => [ 'posts' => [ 10 => $page( '2024-01-01', '/about/' ) ] ],
		'expected' => [ $target( 'home', '/' ), $target( 'page', '/about/' ) ],
	],

	// Content rules.
	'testShouldIgnoreANewerDraftAndANewerPasswordProtectedPost'   => [
		'config'   => array_merge(
			$plain,
			[
				'posts' => array_replace(
					$plain['posts'],
					[
						4 => $post( '2024-05-01', '/draft/', [ 'status' => 'draft' ] ),
						5 => $post( '2024-06-01', '/secret/', [ 'password' => 'pw' ] ),
					]
				),
			]
		),
		'expected' => $filter_expected,
	],
	'testShouldSkipAPostOfAnotherHostAndFallForwardToTheNextOne'  => [
		'config'   => array_merge(
			$plain,
			[
				'posts' => array_replace(
					$plain['posts'],
					[ 4 => $post( '2024-05-01', '/x/', [ 'url' => 'https://elsewhere.example.org/x/' ] ) ]
				),
			]
		),
		'expected' => [ $target( 'home', '/' ), $target( 'post', '/latest-post/' ), $target( 'page', '/contact/' ), $target( 'archive', '/category/news/' ) ],
	],
	'testShouldSkipAnAddressLongerThan300CharactersAndFallForward' => [
		'config'   => array_merge(
			$plain,
			[
				'posts' => array_replace(
					$plain['posts'],
					[ 4 => $post( '2024-05-01', '/' . str_repeat( 'a', 300 ) . '/' ) ]
				),
			]
		),
		'expected' => $filter_expected,
	],
	'testPlainPermalinksShouldKeepTheQueryString'                 => [
		'config'   => [
			'home'           => 'https://example.com',
			'posts_page_url' => 'https://example.com',
			'posts'          => [
				3  => $post( '2024-04-01', '/?p=3' ),
				11 => $page( '2024-02-01', '/?page_id=11' ),
			],
			'terms'          => [
				[
					'id'       => 2,
					'taxonomy' => 'category',
					'count'    => 1,
					'link'     => $u( '/?cat=2' ),
				],
			],
		],
		'expected' => [ $target( 'home', '/' ), $target( 'post', '/?p=3' ), $target( 'page', '/?page_id=11' ), $target( 'archive', '/?cat=2' ) ],
	],
	'testHomeAndAPlainPermalinkOfTheSameHostShouldBeDistinct'      => [
		'config'   => [
			'posts' => [ 5 => $post( '2024-04-01', '/?p=5' ) ],
		],
		'expected' => [ $target( 'home', '/' ), $target( 'post', '/?p=5' ) ],
	],
	'testShouldKeepTheSubdirectoryAndSkipAPageOutsideIt'          => [
		'config'   => [
			'home'  => 'https://example.com/blog',
			'posts' => [
				3 => $post( '2024-04-01', '/outside/' ),
				4 => $post( '2024-03-01', '/blog/inside/' ),
			],
		],
		'expected' => [
			[
				'id'  => 'home',
				'url' => 'https://example.com/blog/',
			],
			$target( 'post', '/blog/inside/' ),
		],
	],
	'testShouldSkipTheFrontPageSeenAsAPage'                        => [
		'config'   => [
			'posts' => [
				10 => $page( '2024-05-01', '/' ),
				11 => $page( '2024-01-01', '/contact/' ),
			],
		],
		'expected' => [ $target( 'home', '/' ), $target( 'page', '/contact/' ) ],
	],
	'testShouldNotChooseThePrivacyPolicyOrThePostsPageAsAPage'     => [
		'config'   => [
			'privacy_url'    => $u( '/privacy/' ),
			'posts_page_url' => $u( '/blog/' ),
			'posts'          => [
				10 => $page( '2024-06-01', '/privacy/' ),
				12 => $page( '2024-05-01', '/blog/' ),
				11 => $page( '2024-01-01', '/contact/' ),
			],
		],
		'expected' => [ $target( 'home', '/' ), $target( 'page', '/contact/' ), $target( 'archive', '/blog/' ) ],
	],
	'testArchiveShouldFallBackToThePostsPageWhenItIsPublic'        => [
		'config'   => [
			'posts_page_url' => $u( '/blog/' ),
			'posts'          => [ 12 => $page( '2024-05-01', '/blog/' ) ],
		],
		'expected' => [ $target( 'home', '/' ), $target( 'archive', '/blog/' ) ],
	],
	'testArchiveShouldNotChooseADraftPostsPage'                    => [
		'config'   => [
			'posts_page_url' => $u( '/blog/' ),
			'posts'          => [ 12 => $page( '2024-05-01', '/blog/', [ 'status' => 'draft' ] ) ],
		],
		'expected' => [ $target( 'home', '/' ) ],
	],
	'testArchiveShouldSkipAnEmptyTermAndUseTheNextTaxonomy'        => [
		'config'   => [
			'taxonomies' => [
				'category' => 'category_name',
				'genre'    => 'genre',
				'post_tag' => 'tag',
			],
			'terms'      => [
				[
					'id'       => 2,
					'taxonomy' => 'category',
					'count'    => 0,
					'link'     => $u( '/category/empty/' ),
				],
				[
					'id'       => 8,
					'taxonomy' => 'post_tag',
					'count'    => 3,
					'link'     => $u( '/tag/z/' ),
				],
				[
					'id'       => 9,
					'taxonomy' => 'genre',
					'count'    => 1,
					'link'     => $u( '/genre/jazz/' ),
				],
			],
		],
		'expected' => [ $target( 'home', '/' ), $target( 'archive', '/genre/jazz/' ) ],
	],

	// WooCommerce.
	'testCacheRejectedCartAndCheckoutShouldBeSkippedWhenTheMenuLinksToThem'     => [
		'config'   => array_merge(
			$woo,
			[
				'menus' => [
					5 => [
						[
							'type'      => 'post_type',
							'object_id' => 20,
							'object'    => 'page',
						],
						[
							'type'      => 'post_type',
							'object_id' => 21,
							'object'    => 'page',
						],
						[
							'type'      => 'post_type',
							'object_id' => 10,
							'object'    => 'page',
						],
					],
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'product', '/product/p/' ),
			$target( 'form', '/contact/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
		],
	],
	'testProductShouldFallBackToTheShopWhenThereIsNoProduct'       => [
		'config'   => array_merge( $woo, [ 'posts' => array_diff_key( $woo['posts'], [ 40 => 1 ] ) ] ),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'product', '/shop/' ),
			$target( 'form', '/contact/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
		],
	],
	'testProductSlotShouldBeSkippedWithoutProductAndShop'          => [
		'config'   => array_merge(
			$woo,
			[
				'wc_pages' => [
					'cart'     => 20,
					'checkout' => 21,
				],
				'posts'    => array_diff_key( $woo['posts'], [ 40 => 1 ] ),
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'form', '/contact/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/shop/' ),
		],
	],
	'testWooCommerceSlotsShouldBeSkippedWhenWooCommerceIsNotActive' => [
		'config'   => array_merge( $woo, [ 'constants' => [ 'WPCF7_VERSION' => true ] ] ),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'form', '/contact/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/shop/' ),
		],
	],

	// Form plugins.
	'testContactForm7ShortcodeShouldBeFound'                       => [
		'config'   => $form_site( [ 'WPCF7_VERSION' => true ], '[contact-form-7 id="1"]' ),
		'expected' => [ $target( 'home', '/' ), $target( 'form', '/form/' ), $target( 'page', '/about/' ) ],
	],
	'testContactForm7BlockShouldBeFound'                           => [
		'config'   => $form_site( [ 'WPCF7_VERSION' => true ], '<!-- wp:contact-form-7/contact-form-selector {"id":1} /-->' ),
		'expected' => [ $target( 'home', '/' ), $target( 'form', '/form/' ), $target( 'page', '/about/' ) ],
	],
	'testWPFormsShortcodeShouldBeFound'                            => [
		'config'   => $form_site( [ 'WPFORMS_VERSION' => true ], '[wpforms id="3"]' ),
		'expected' => [ $target( 'home', '/' ), $target( 'form', '/form/' ), $target( 'page', '/about/' ) ],
	],
	'testWPFormsBlockShouldBeFound'                                => [
		'config'   => $form_site( [ 'WPFORMS_VERSION' => true ], '<!-- wp:wpforms/form-selector {"formId":"3"} /-->' ),
		'expected' => [ $target( 'home', '/' ), $target( 'form', '/form/' ), $target( 'page', '/about/' ) ],
	],
	'testGravityFormsShortcodeShouldBeFound'                       => [
		'config'   => $form_site( [ 'GF_MIN_WP_VERSION' => true ], '[gravityform id="2"]' ),
		'expected' => [ $target( 'home', '/' ), $target( 'form', '/form/' ), $target( 'page', '/about/' ) ],
	],
	'testGravityFormsBlockShouldBeFound'                           => [
		'config'   => $form_site( [ 'GF_MIN_WP_VERSION' => true ], '<!-- wp:gravityforms/form {"formId":"2"} /-->' ),
		'expected' => [ $target( 'home', '/' ), $target( 'form', '/form/' ), $target( 'page', '/about/' ) ],
	],
	'testFluentFormsShortcodeShouldBeFound'                        => [
		'config'   => $form_site( [ 'FLUENTFORM' => true ], '[fluentform id="4"]' ),
		'expected' => [ $target( 'home', '/' ), $target( 'form', '/form/' ), $target( 'page', '/about/' ) ],
	],
	'testFluentFormsBlockShouldBeFound'                            => [
		'config'   => $form_site( [ 'FLUENTFORM' => true ], '<!-- wp:fluentfom/guten-block {"formId":"4"} /-->' ),
		'expected' => [ $target( 'home', '/' ), $target( 'form', '/form/' ), $target( 'page', '/about/' ) ],
	],
	'testAFormShortcodeShouldBeIgnoredWhenItsPluginIsNotActive'    => [
		'config'   => $form_site( [], '[contact-form-7 id="1"]' ),
		'expected' => [ $target( 'home', '/' ), $target( 'page', '/form/' ) ],
	],
	'testNoFormSlotWhenNoPageHoldsAForm'                           => [
		'config'   => $form_site( [ 'WPCF7_VERSION' => true ], 'No form here' ),
		'expected' => [ $target( 'home', '/' ), $target( 'page', '/form/' ) ],
	],
	'testAPasswordProtectedFormPageShouldNotBeChosen'              => [
		'config'   => array_replace_recursive(
			$form_site( [ 'WPCF7_VERSION' => true ], '[contact-form-7 id="1"]' ),
			[ 'posts' => [ 11 => [ 'password' => 'pw' ] ] ]
		),
		'expected' => [ $target( 'home', '/' ), $target( 'page', '/about/' ) ],
	],

	// Menus.
	'testMenuShouldKeepOnlyTopLevelItems'                          => [
		'config'   => $with_menu(
			[
				array_merge( $menu_pages[1], [ 'parent' => 99 ] ),
				$menu_pages[0],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testMenuShouldSkipAnItemOfANonPublicPostTypeAndAnAttachment' => [
		'config'   => array_replace_recursive(
			$with_menu(
				[
					[
						'type'      => 'post_type',
						'object_id' => 15,
						'object'    => 'internal',
					],
					[
						'type'      => 'post_type',
						'object_id' => 16,
						'object'    => 'attachment',
					],
					$menu_pages[0],
				]
			),
			[
				'private_types' => [ 'internal' ],
				'posts'         => [
					15 => $post( '2023-01-01', '/internal/note/', [ 'type' => 'internal' ] ),
					16 => $post( '2023-01-01', '/about/photo/', [ 'type' => 'attachment' ] ),
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testAFormPageAmongTheFirstHundredPagesShouldBeFound'          => [
		'config'   => $many_pages( 100 ),
		'expected' => [ $target( 'home', '/' ), $target( 'form', '/p/form/' ), $target( 'page', '/p/99/' ) ],
	],
	'testAFormPageBeyondTheFirstHundredPagesIsNotSearched'         => [
		'config'   => $many_pages( 101 ),
		'expected' => [ $target( 'home', '/' ), $target( 'page', '/p/100/' ) ],
	],
	'testMenuShouldSkipADraftAPasswordProtectedPageAndThePrivacyPolicy' => [
		'config'   => array_replace_recursive(
			$with_menu(
				[
					[
						'type'      => 'post_type',
						'object_id' => 12,
						'object'    => 'page',
					],
					[
						'type'      => 'post_type',
						'object_id' => 13,
						'object'    => 'page',
					],
					[
						'type'      => 'post_type',
						'object_id' => 14,
						'object'    => 'page',
					],
					$menu_pages[0],
				]
			),
			[
				'privacy_url' => $u( '/privacy/' ),
				'posts'       => [
					12 => $page( '2023-01-01', '/draft-page/', [ 'status' => 'draft' ] ),
					13 => $page( '2023-01-01', '/locked/', [ 'password' => 'pw' ] ),
					14 => $page( '2023-01-01', '/privacy/' ),
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testMenuCustomLinksShouldAcceptOnlyPagesOfTheSite'            => [
		'config'   => $with_menu(
			[
				[ 'type' => 'custom', 'url' => '#' ],
				[ 'type' => 'custom', 'url' => 'https://elsewhere.example.org/page/' ],
				[ 'type' => 'custom', 'url' => 'https://user:pw@example.com/page/' ],
				[ 'type' => 'custom', 'url' => $u( '/wp-login.php?action=logout' ) ],
				[ 'type' => 'custom', 'url' => $u( '/wp-admin/options.php' ) ],
				[ 'type' => 'custom', 'url' => $u( '/wp-json/wp/v2/posts' ) ],
				[ 'type' => 'custom', 'url' => $u( '/wp-admin' ) ],
				[ 'type' => 'custom', 'url' => $u( '/?rest_route=/wp/v2/posts' ) ],
				[ 'type' => 'custom', 'url' => $u( '/cart/?add-to-cart=7' ) ],
				[ 'type' => 'custom', 'url' => $u( '/?add-to-cart=7' ) ],
				[ 'type' => 'custom', 'url' => $u( '/offers/' ) ],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/offers/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testMenuCustomLinkShouldAcceptAPathThatOnlyStartsLikeAnExcludedOne' => [
		'config'   => $with_menu( [ [ 'type' => 'custom', 'url' => $u( '/wp-admin-tips/' ) ] ] ),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/wp-admin-tips/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testMenuCustomLinkShouldKeepAPlainPermalinkQuery'             => [
		'config'   => $with_menu( [ [ 'type' => 'custom', 'url' => $u( '/?page_id=77' ) ] ] ),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/?page_id=77' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testMenuCustomLinkShouldKeepATaxonomyQueryVariable'           => [
		'config'   => array_merge(
			$with_menu( [ [ 'type' => 'custom', 'url' => $u( '/?genre=jazz' ) ] ] ),
			[
				'taxonomies' => [
					'category' => 'category_name',
					'genre'    => 'genre',
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/?genre=jazz' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testMenuCustomLinkToTheHomepageShouldNotDuplicateHome'        => [
		'config'   => $with_menu(
			[
				[ 'type' => 'custom', 'url' => 'https://example.com' ],
				$menu_pages[0],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testTrailingSlashShouldNotMakeADifferentPage'                 => [
		'config'   => array_merge(
			$with_menu(
				[
					[ 'type' => 'custom', 'url' => $u( '/about' ) ],
					$menu_pages[0],
				]
			),
			[
				'posts' => [ 10 => $page( '2024-01-01', '/about/' ) ],
				'terms' => [],
			]
		),
		'expected' => [ $target( 'home', '/' ), $target( 'menu_1', '/about' ) ],
	],
	'testMenuTaxonomyItemShouldNeedPosts'                          => [
		'config'   => array_merge(
			$with_menu(
				[
					[ 'type' => 'taxonomy', 'object_id' => 6, 'object' => 'category' ],
					[ 'type' => 'taxonomy', 'object_id' => 2, 'object' => 'category' ],
				]
			),
			[
				'terms' => [
					[
						'id'       => 6,
						'taxonomy' => 'category',
						'count'    => 0,
						'link'     => $u( '/category/empty/' ),
					],
					$news,
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/category/news/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
		],
	],
	'testExtraMenuPagesShouldOnlyUseTheSlotsLeft'                  => [
		'config'   => [
			'locations' => [ 'primary' => 5 ],
			'posts'     => [
				10 => $page( '2024-01-01', '/a/' ),
				11 => $page( '2024-01-02', '/b/' ),
				12 => $page( '2024-01-03', '/c/' ),
				13 => $page( '2024-01-04', '/d/' ),
				14 => $page( '2024-01-05', '/e/' ),
			],
			'menus'     => [
				5 => array_map(
					function ( $id ) {
						return [
							'type'      => 'post_type',
							'object_id' => $id,
							'object'    => 'page',
						];
					},
					[ 10, 11, 12, 13, 14 ]
				),
			],
		],
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/a/' ),
			$target( 'page', '/e/' ),
			$target( 'menu_2', '/b/' ),
			$target( 'menu_3', '/c/' ),
		],
	],
	'testMenuLocationNamedPrimaryMenuShouldBeChosenOverFooterAndOthers' => [
		'config'   => array_replace(
			$plain,
			[
				'locations' => [
					'footer'       => 7,
					'sidebar'      => 8,
					'primary-menu' => 5,
				],
				'menus'     => [
					7 => [ $menu_pages[1] ],
					8 => [ $menu_pages[1] ],
					5 => [ $menu_pages[0] ],
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testMenuLocationRankingShouldPreferPrimaryThenMainThenHeaderThenMenu1' => [
		'config'   => array_replace(
			$plain,
			[
				'locations' => [
					'menu-1'          => 1,
					'header_menu'     => 2,
					'main_navigation' => 3,
					'extra'           => 4,
				],
				'menus'     => [
					1 => [ $menu_pages[1] ],
					2 => [ $menu_pages[1] ],
					3 => [ $menu_pages[0] ],
					4 => [ $menu_pages[1] ],
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testMenuLocationMaintenanceShouldNotBeTakenForTheMainMenu' => [
		'config'   => array_replace(
			$plain,
			[
				'locations' => [
					'maintenance-menu' => 1,
					'main_menu'        => 2,
				],
				'menus'     => [
					1 => [ $menu_pages[1] ],
					2 => [ $menu_pages[0] ],
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testMenuLocationMenu1ShouldBeUsedWhenNothingIsNamedMain'      => [
		'config'   => array_replace(
			$plain,
			[
				'locations' => [
					'zzz'    => 2,
					'menu-1' => 1,
				],
				'menus'     => [
					1 => [ $menu_pages[0] ],
					2 => [ $menu_pages[1] ],
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testFooterAndSocialLocationsShouldBeIgnoredInFavourOfAClassicMenu' => [
		'config'   => array_replace(
			$plain,
			[
				'locations'     => [
					'footer-menu'  => 7,
					'social-links' => 8,
				],
				'classic_menus' => [ 9 ],
				'menus'         => [
					7 => [ $menu_pages[1] ],
					8 => [ $menu_pages[1] ],
					9 => [ $menu_pages[0] ],
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],
	'testShouldUseTheNextMenuWhenTheFirstHasNoUsableItem'          => [
		'config'   => array_replace(
			$plain,
			[
				'locations'     => [ 'primary' => 5 ],
				'classic_menus' => [ 5, 6 ],
				'menus'         => [
					5 => [ [ 'type' => 'custom', 'url' => '#' ] ],
					6 => [ $menu_pages[0] ],
				],
			]
		),
		'expected' => [
			$target( 'home', '/' ),
			$target( 'menu_1', '/about/' ),
			$target( 'post', '/latest-post/' ),
			$target( 'page', '/contact/' ),
			$target( 'archive', '/category/news/' ),
		],
	],

	// Filter.
	'testFilterShouldChangeTheList'                                => [
		'config'   => array_merge( $plain, [ 'filter' => [ $target( 'home', '/' ), $target( 'special', '/special/' ) ] ] ),
		'expected' => [ $target( 'home', '/' ), $target( 'special', '/special/' ) ],
	],
	'testFilterShouldPutTheHomepageFirst'                          => [
		'config'   => array_merge( $plain, [ 'filter' => [ $target( 'special', '/special/' ), $target( 'home', '/' ) ] ] ),
		'expected' => [ $target( 'home', '/' ), $target( 'special', '/special/' ) ],
	],
	'testFilterShouldGetTheHomepageBackWhenItIsMissing'            => [
		'config'   => array_merge( $plain, [ 'filter' => [ $target( 'special', '/special/' ) ] ] ),
		'expected' => [ $target( 'home', '/' ), $target( 'special', '/special/' ) ],
	],
	'testFilterShouldNotDuplicateTheHomepageWhenItComesUnderAnotherId' => [
		'config'   => array_merge( $plain, [ 'filter' => [ $target( 'start', '/' ), $target( 'special', '/special/' ) ] ] ),
		'expected' => [ $target( 'home', '/' ), $target( 'special', '/special/' ) ],
	],
	'testFilterItemWithTheHomeIdButAnotherUrlShouldNotReplaceTheHomepage' => [
		'config'   => array_merge( $plain, [ 'filter' => [ $target( 'home', '/special/' ), $target( 'other', '/about/' ) ] ] ),
		'expected' => [ $target( 'home', '/' ), $target( 'other', '/about/' ) ],
	],
	'testFilterShouldDropABadIdADuplicateAndAnotherHost'           => [
		'config'   => array_merge(
			$plain,
			[
				'filter' => [
					$target( 'home', '/' ),
					$target( 'bad id!', '/a/' ),
					$target( str_repeat( 'x', 65 ), '/b/' ),
					$target( 'dup', '/c/' ),
					$target( 'dup', '/d/' ),
					$target( 'same_url', '/c' ),
					[ 'id' => 'other', 'url' => 'https://elsewhere.example.org/' ],
					[ 'id' => 'userinfo', 'url' => 'https://u:p@example.com/e/' ],
					[ 'id' => 'nourl' ],
					[ 'id' => 12, 'url' => $u( '/f/' ) ],
					'not an item',
					$target( 'long', '/' . str_repeat( 'a', 300 ) ),
				],
			]
		),
		'expected' => [ $target( 'home', '/' ), $target( 'dup', '/c/' ) ],
	],
	'testFilterShouldKeepAtMostTenPages'                           => [
		'config'   => array_merge(
			$plain,
			[
				'filter' => array_map(
					function ( $number ) use ( $target ) {
						return $target( 'p' . $number, '/p' . $number . '/' );
					},
					range( 1, 14 )
				),
			]
		),
		'expected' => array_merge(
			[ $target( 'home', '/' ) ],
			array_map(
				function ( $number ) use ( $target ) {
					return $target( 'p' . $number, '/p' . $number . '/' );
				},
				range( 1, 9 )
			)
		),
	],
	'testFilterReturningNothingUsableShouldGiveBackTheChosenList'  => [
		'config'   => array_merge( $plain, [ 'filter' => [ [ 'id' => 'other', 'url' => 'https://elsewhere.example.org/' ] ] ] ),
		'expected' => $filter_expected,
	],
	'testFilterReturningAnEmptyListShouldGiveBackTheChosenList'    => [
		'config'   => array_merge( $plain, [ 'filter' => [] ] ),
		'expected' => $filter_expected,
	],
	'testFilterReturningANonArrayShouldGiveBackTheChosenList'      => [
		'config'   => array_merge( $plain, [ 'filter' => 'nothing' ] ),
		'expected' => $filter_expected,
	],
];
