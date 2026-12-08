<?php

return [
	'testPrefillShouldKeepTheVisibleRecommendationsWithoutTheRefusedOnes' => [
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
					[ 'option_slug' => 'minify_css' ],
					[ 'title' => 'no slug' ],
				],
			],
		],
		'expected' => [ 'minify_css', 'delay_js' ],
	],
	'testPrefillShouldBeEmptyWithoutCachedRecommendations' => [
		'config'   => [ 'recommendations' => false ],
		'expected' => [],
	],
];
