<?php

return [
	'testPrefillShouldKeepTheVisibleRecommendationsWithoutTheExcludedOnes' => [
		'config'   => [
			'recommendations' => [
				'status'          => 'completed',
				'recommendations' => [
					[ 'option_slug' => 'minify_css' ],
					[ 'option_slug' => 'optimize_css_delivery' ],
					[ 'option_slug' => 'plugin_rocketcdn', 'hidden' => true ],
					[ 'option_slug' => 'delay_js' ],
					[ 'option_slug' => 'delay_js_execution_safe_mode' ],
					[ 'option_slug' => 'minify_concatenate_js' ],
					[ 'option_slug' => 'remove_unused_css' ],
					[ 'option_slug' => 'plugin_imagify' ],
					[ 'option_slug' => 'plugin_rocketcdn' ],
					[ 'option_slug' => 'lazyload' ],
					[ 'option_slug' => 'minify_css' ],
					[ 'title' => 'no slug' ],
				],
			],
		],
		'expected' => [ 'minify_css', 'lazyload' ],
	],
	'testPrefillShouldGiveNothingWithoutCachedRecommendations' => [
		'config'   => [ 'recommendations' => false ],
		'expected' => [],
	],
	'testPrefillShouldGiveNothingWhileTheRecommendationsLoad' => [
		'config'   => [
			'recommendations' => [
				'status'          => 'loading',
				'recommendations' => [
					[ 'option_slug' => 'lazyload' ],
				],
			],
		],
		'expected' => [],
	],
	'testPrefillShouldGiveNothingWithoutTrackedPages' => [
		'config'   => [
			'tracked'         => false,
			'recommendations' => [
				'status'          => 'completed',
				'recommendations' => [
					[ 'option_slug' => 'lazyload' ],
				],
			],
		],
		'expected' => [],
	],
	'testPrefillShouldKeepTheComingSoonOptionsTheFilterRemoves' => [
		'config'   => [
			'coming_soon'     => [ 'remove_unused_css' ],
			'recommendations' => [
				'status'          => 'completed',
				'recommendations' => [
					[ 'option_slug' => 'delay_js' ],
					[ 'option_slug' => 'remove_unused_css' ],
					[ 'option_slug' => 'plugin_imagify' ],
					[ 'option_slug' => 'lazyload' ],
				],
			],
		],
		'expected' => [ 'delay_js', 'lazyload' ],
	],
	'testPrefillShouldGiveNothingWhenOnlyExcludedOptionsAreRecommended' => [
		'config'   => [
			'recommendations' => [
				'status'          => 'completed',
				'recommendations' => [
					[ 'option_slug' => 'delay_js' ],
					[ 'option_slug' => 'remove_unused_css' ],
					[ 'option_slug' => 'lazyload', 'hidden' => true ],
				],
			],
		],
		'expected' => [],
	],
];
