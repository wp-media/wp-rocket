<?php

$default_options = [
	'lazyload',
	'lazyload_iframes',
	'lazyload_youtube',
	'lazyload_css_bg_img',
	'image_dimensions',
	'host_fonts_locally',
	'auto_preload_fonts',
	'defer_all_js',
];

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
	'testPrefillShouldGiveTheDefaultOptionsWithoutCachedRecommendations' => [
		'config'   => [ 'recommendations' => false ],
		'expected' => $default_options,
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
	'testDefaultOptionsShouldIncludeTheComingSoonOptionsWhenTheFilterRemovesThem' => [
		'config'   => [
			'coming_soon'     => [],
			'recommendations' => false,
		],
		'expected' => array_merge( $default_options, [ 'delay_js', 'remove_unused_css' ] ),
	],
	'testPrefillShouldGiveTheDefaultOptionsWhenOnlyExcludedOptionsAreRecommended' => [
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
		'expected' => $default_options,
	],
];
