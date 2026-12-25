<?php

return [
	'testShouldDisplayLoadingStateWhenNoTransientData' => [
		'config'   => [
			'transient_data' => null,
			'pm_data'        => [
				[
					'url'       => 'http://example.org',
					'status'    => 'in-progress',
					'is_mobile' => 0,
					'job_id'    => 'test_job_123',
				],
			],
		],
		'expected' => [
			'state'        => 'loading',
			'contains'     => [
				'wpr-recommendations__loading',
			],
			'not_contains' => [
				'wpr-recommendations__list',
			],
		],
	],

	'testShouldDisplayLoadingStateWhenStatusIsPending' => [
		'config'   => [
			'transient_data' => [
				'status'          => 'pending',
				'recommendations' => [],
				'timestamp'       => time(),
				'language'        => 'en',
			],
		],
		'expected' => [
			'state'        => 'loading',
			'contains'     => [
				'wpr-recommendations__loading',
			],
			'not_contains' => [
				'wpr-recommendations__list',
			],
		],
	],

	'testShouldDisplayFailedStateWhenStatusIsFailed'   => [
		'config'   => [
			'transient_data' => [
				'status'          => 'failed',
				'recommendations' => [],
				'error_message'   => 'API connection failed',
				'timestamp'       => time(),
				'language'        => 'en',
			],
		],
		'expected' => [
			'state'        => 'failed',
			'contains'     => [
				'wpr-recommendations__failed',
				'recommendations are currently unavailable',
			],
			'not_contains' => [
				'wpr-recommendations__loading',
				'wpr-recommendations__list',
				'wpr-recommendations__success',
				'wpr-recommendations__no-pages',
			],
		],
	],

	'testShouldDisplayNoPagesStateWhenNoTrackedPagesAndCachedFailed' => [
		'config'   => [
			'pm_data'        => [],
			'transient_data' => [
				'status'          => 'failed',
				'recommendations' => [],
				'error'           => 'Recommendations unavailable',
				'timestamp'       => time(),
				'language'        => 'en',
			],
		],
		'expected' => [
			'state'        => 'no-pages',
			'contains'     => [
				'wpr-recommendations__no-pages',
				'Add a first page to get performance recommendations.',
			],
			'not_contains' => [
				'wpr-recommendations__failed',
				'recommendations are currently unavailable',
			],
		],
	],

	'testShouldDisplayNoPagesStateWhenNoTrackedPagesAndNoCache' => [
		'config'   => [
			'pm_data' => [],
		],
		'expected' => [
			'state'        => 'no-pages',
			'contains'     => [
				'Add a first page to get performance recommendations.',
			],
			'not_contains' => [
				'wpr-recommendations__loading',
			],
		],
	],

	'testShouldDisplaySuccessStateWhenCompletedWithNoRecommendations' => [
		'config'   => [
			'transient_data' => [
				'status'          => 'completed',
				'recommendations' => [],
				'timestamp'       => time(),
				'language'        => 'en',
			],
		],
		'expected' => [
			// Note: state is 'completed' but template renders success partial when recommendations are empty.
			'state'        => 'completed',
			'contains'     => [
				'wpr-recommendations__success',
				'Your website is doing great!',
				'All recommended settings are enabled!',
			],
			'not_contains' => [
				'wpr-recommendations__loading',
				'wpr-recommendations__list',
				'wpr-recommendations__failed',
			],
		],
	],

	'testShouldDisplayCompletedStateWithSingleRecommendation' => [
		'config'   => [
			'transient_data' => [
				'status'          => 'completed',
				'recommendations' => [
					[
						'option_slug'    => 'delay_js',
						'priority'       => 10,
						'title'          => 'Enable Delay JavaScript Execution',
						'description'    => 'Defer loading of non-critical JavaScript files.',
						'learn_more_url' => 'https://docs.wp-rocket.me/article/1265-delay-javascript-execution',
						'icon_slug'      => 'javascript',
						'lcp_impact'     => 100,
						'ttfb_impact'    => null,
						'cls_impact'     => null,
						'tbt_impact'     => 25,
					],
				],
				'timestamp'       => time(),
				'language'        => 'en',
			],
		],
		'expected' => [
			'state'                => 'completed',
			'recommendation_count' => 1,
			'contains'             => [
				'wpr-recommendations__list',
				'Enable Delay JavaScript Execution',
				'Defer loading of non-critical JavaScript files.',
				'More info',
				'data-wap-prompt="I need help with &#039;Rocket Insights&#039; &gt; &#039;Enable Delay JavaScript Execution&#039;"',
				'Activate',
			],
			'impact_tags'          => [
				'lcp',
				'tbt',
			],
			'show_load_more'       => false,
			'not_contains'         => [
				'wpr-recommendations__loading',
				'wpr-recommendations__failed',
				'wpr-recommendations__success',
			],
		],
	],

	'testShouldDisplayCompletedStateWithMultipleRecommendations' => [
		'config'   => [
			'transient_data' => [
				'status'          => 'completed',
				'recommendations' => [
					[
						'option_slug'    => 'delay_js',
						'priority'       => 10,
						'title'          => 'Enable Delay JavaScript Execution',
						'description'    => 'Defer loading of non-critical JavaScript files.',
						'learn_more_url' => 'https://docs.wp-rocket.me/delay-js',
						'icon_slug'      => 'javascript',
						'lcp_impact'     => 100,
						'ttfb_impact'    => null,
						'cls_impact'     => null,
						'tbt_impact'     => 25,
					],
					[
						'option_slug'    => 'remove_unused_css',
						'priority'       => 20,
						'title'          => 'Remove Unused CSS',
						'description'    => 'Reduce page weight by removing unused CSS.',
						'learn_more_url' => 'https://docs.wp-rocket.me/rucss',
						'icon_slug'      => 'css',
						'lcp_impact'     => 80,
						'ttfb_impact'    => null,
						'cls_impact'     => 15,
						'tbt_impact'     => null,
					],
					[
						'option_slug'    => 'lazyload_images',
						'priority'       => 30,
						'title'          => 'Enable LazyLoad for Images',
						'description'    => 'Load images only when they enter the viewport.',
						'learn_more_url' => 'https://docs.wp-rocket.me/lazyload',
						'icon_slug'      => 'image',
						'lcp_impact'     => 60,
						'ttfb_impact'    => null,
						'cls_impact'     => null,
						'tbt_impact'     => null,
					],
				],
				'timestamp'       => time(),
				'language'        => 'en',
			],
		],
		'expected' => [
			'state'                => 'completed',
			'recommendation_count' => 3,
			'contains'             => [
				'Enable Delay JavaScript Execution',
				'Remove Unused CSS',
				'Enable LazyLoad for Images',
			],
			'show_load_more'       => false,
		],
	],

	'testShouldShowLoadMoreWhenMoreThanThreeRecommendations' => [
		'config'   => [
			'transient_data' => [
				'status'          => 'completed',
				'recommendations' => [
					[
						'option_slug'    => 'delay_js',
						'priority'       => 10,
						'title'          => 'Enable Delay JavaScript Execution',
						'description'    => 'Defer loading of non-critical JavaScript files.',
						'learn_more_url' => 'https://docs.wp-rocket.me/delay-js',
						'icon_slug'      => 'javascript',
						'lcp_impact'     => 100,
						'ttfb_impact'    => null,
						'cls_impact'     => null,
						'tbt_impact'     => null,
					],
					[
						'option_slug'    => 'remove_unused_css',
						'priority'       => 20,
						'title'          => 'Remove Unused CSS',
						'description'    => 'Reduce page weight by removing unused CSS.',
						'learn_more_url' => 'https://docs.wp-rocket.me/rucss',
						'icon_slug'      => 'css',
						'lcp_impact'     => 80,
						'ttfb_impact'    => null,
						'cls_impact'     => null,
						'tbt_impact'     => null,
					],
					[
						'option_slug'    => 'lazyload_images',
						'priority'       => 30,
						'title'          => 'Enable LazyLoad for Images',
						'description'    => 'Load images only when they enter the viewport.',
						'learn_more_url' => 'https://docs.wp-rocket.me/lazyload',
						'icon_slug'      => 'image',
						'lcp_impact'     => null,
						'ttfb_impact'    => null,
						'cls_impact'     => null,
						'tbt_impact'     => null,
					],
					[
						'option_slug'    => 'minify_css',
						'priority'       => 40,
						'title'          => 'Minify CSS Files',
						'description'    => 'Reduce file size by removing unnecessary characters.',
						'learn_more_url' => 'https://docs.wp-rocket.me/minify-css',
						'icon_slug'      => 'minify',
						'lcp_impact'     => null,
						'ttfb_impact'    => 10,
						'cls_impact'     => null,
						'tbt_impact'     => null,
					],
				],
				'timestamp'       => time(),
				'language'        => 'en',
			],
		],
		'expected' => [
			'state'                => 'completed',
			'recommendation_count' => 4,
			'contains'             => [
				'Enable Delay JavaScript Execution',
				'Remove Unused CSS',
				'Enable LazyLoad for Images',
				'Minify CSS Files',
				'More Recommendations',
			],
			'show_load_more'       => true,
		],
	],

	'testShouldDisplayAllImpactTags'                   => [
		'config'   => [
			'transient_data' => [
				'status'          => 'completed',
				'recommendations' => [
					[
						'option_slug'    => 'test_option',
						'priority'       => 10,
						'title'          => 'Test Recommendation',
						'description'    => 'This recommendation has all impact metrics.',
						'learn_more_url' => 'https://docs.wp-rocket.me/test',
						'icon_slug'      => 'test',
						'lcp_impact'     => 100,
						'ttfb_impact'    => 50,
						'cls_impact'     => 25,
						'tbt_impact'     => 75,
					],
				],
				'timestamp'       => time(),
				'language'        => 'en',
			],
		],
		'expected' => [
			'state'       => 'completed',
			'impact_tags' => [
				'lcp',
				'ttfb',
				'cls',
				'tbt',
			],
		],
	],

	'testShouldNotShowImpactTagsWhenAllNull'           => [
		'config'   => [
			'transient_data' => [
				'status'          => 'completed',
				'recommendations' => [
					[
						'option_slug'    => 'test_option',
						'priority'       => 10,
						'title'          => 'Test Recommendation Without Impact',
						'description'    => 'This recommendation has no impact metrics.',
						'learn_more_url' => 'https://docs.wp-rocket.me/test',
						'icon_slug'      => 'test',
						'lcp_impact'     => null,
						'ttfb_impact'    => null,
						'cls_impact'     => null,
						'tbt_impact'     => null,
					],
				],
				'timestamp'       => time(),
				'language'        => 'en',
			],
		],
		'expected' => [
			'state'        => 'completed',
			'contains'     => [
				'Test Recommendation Without Impact',
			],
			'not_contains' => [
				'wpr-recommendation-item__impact-tags',
			],
		],
	],

	'testShouldLinkActivateToThePageOfEachOption'      => [
		'config'   => [
			'transient_data' => [
				'status'          => 'completed',
				'recommendations' => [
					[
						'option_slug' => 'image_dimensions',
						'priority'    => 1,
						'title'       => 'Recommendation image_dimensions',
					],
					[
						'option_slug' => 'delay_js',
						'priority'    => 2,
						'title'       => 'Recommendation delay_js',
					],
					[
						'option_slug' => 'manual_preload',
						'priority'    => 3,
						'title'       => 'Recommendation manual_preload',
					],
					[
						'option_slug' => 'performance_monitoring',
						'priority'    => 4,
						'title'       => 'Recommendation performance_monitoring',
					],
					[
						'option_slug' => 'database_revisions',
						'priority'    => 5,
						'title'       => 'Recommendation database_revisions',
					],
					[
						'option_slug' => 'cdn',
						'priority'    => 6,
						'title'       => 'Recommendation cdn',
					],
					[
						'option_slug' => 'control_heartbeat',
						'priority'    => 7,
						'title'       => 'Recommendation control_heartbeat',
					],
					[
						'option_slug' => 'cache_logged_user',
						'priority'    => 8,
						'title'       => 'Recommendation cache_logged_user',
					],
					[
						'option_slug' => 'plugin_imagify',
						'priority'    => 9,
						'title'       => 'Recommendation plugin_imagify',
					],
					[
						'option_slug' => 'not_a_known_option',
						'priority'    => 10,
						'title'       => 'Recommendation not_a_known_option',
					],
				],
				'timestamp'       => time(),
				'language'        => 'en',
			],
		],
		'expected' => [
			'state'                => 'completed',
			'recommendation_count' => 10,
			'contains'             => [
				'href="#media"',
				'data-recommendation="image_dimensions"',
				'href="#file_optimization"',
				'data-recommendation="delay_js"',
				'href="#preload"',
				'data-recommendation="manual_preload"',
				'href="#rocket_insights"',
				'data-recommendation="performance_monitoring"',
				'href="#database"',
				'data-recommendation="database_revisions"',
				'href="#page_cdn"',
				'data-recommendation="cdn"',
				'href="#heartbeat"',
				'data-recommendation="control_heartbeat"',
				'href="#advanced_cache"',
				'data-recommendation="cache_logged_user"',
				'href="#media"',
				'data-recommendation="plugin_imagify"',
				'href="#dashboard"',
				'data-recommendation="not_a_known_option"',
			],
		],
	],
];
