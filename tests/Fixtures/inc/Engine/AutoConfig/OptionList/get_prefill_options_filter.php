<?php

$many = array_map(
	function ( $number ) {
		return 'option_' . $number;
	},
	range( 1, 120 )
);

$long = str_repeat( 'a', 100 );

return [
	'testFilterNotUsedShouldGiveThePluginList' => [
		'config'   => [
			'plugin_list' => [ 'minify_css', 'lazyload' ],
		],
		'expected' => [ 'minify_css', 'lazyload' ],
	],
	'testFilterShouldReceiveThePluginListWithoutTheExcludedOptions' => [
		'config'   => [
			'plugin_list' => [ 'minify_css', 'remove_unused_css', 'optimize_css_delivery', 'lazyload' ],
			'filtered'    => [ 'minify_css', 'lazyload' ],
			'received'    => [ 'minify_css', 'lazyload' ],
		],
		'expected' => [ 'minify_css', 'lazyload' ],
	],
	'testFilterShouldAddAnOptionTheComingSoonListLeftOut' => [
		'config'   => [
			'plugin_list' => [ 'minify_css' ],
			'filtered'    => [ 'minify_css', 'remove_unused_css' ],
			'received'    => [ 'minify_css' ],
		],
		'expected' => [ 'minify_css', 'remove_unused_css' ],
	],
	'testFilterShouldRemoveOptions' => [
		'config'   => [
			'plugin_list' => [ 'minify_css', 'lazyload', 'emoji' ],
			'filtered'    => [ 'lazyload' ],
			'received'    => [ 'minify_css', 'lazyload', 'emoji' ],
		],
		'expected' => [ 'lazyload' ],
	],
	'testFilterShouldReorderOptions' => [
		'config'   => [
			'plugin_list' => [ 'minify_css', 'lazyload', 'emoji' ],
			'filtered'    => [ 'emoji', 'minify_css', 'lazyload' ],
			'received'    => [ 'minify_css', 'lazyload', 'emoji' ],
		],
		'expected' => [ 'emoji', 'minify_css', 'lazyload' ],
	],
	'testFilterShouldDropDuplicatesKeepingTheFirst' => [
		'config'   => [
			'plugin_list' => [ 'minify_css' ],
			'filtered'    => [ 'lazyload', 'minify_css', 'lazyload', 'minify_css' ],
			'received'    => [ 'minify_css' ],
		],
		'expected' => [ 'lazyload', 'minify_css' ],
	],
	'testFilterShouldDropItemsThatAreNotStrings' => [
		'config'   => [
			'plugin_list' => [ 'minify_css' ],
			'filtered'    => [ 'emoji', 5, null, [ 'x' ], true, 1.5, 'lazyload' ],
			'received'    => [ 'minify_css' ],
		],
		'expected' => [ 'emoji', 'lazyload' ],
	],
	'testFilterShouldDropInvalidOptionIds' => [
		'config'   => [
			'plugin_list' => [ 'minify_css' ],
			'filtered'    => [ 'has space', 'dot.dot', '', 'semi;colon', "new\nline", 'ünï', 'a/b', 'ok_id-1' ],
			'received'    => [ 'minify_css' ],
		],
		'expected' => [ 'ok_id-1' ],
	],
	'testFilterShouldKeepARefusedOptionItAdds' => [
		'config'   => [
			'plugin_list' => [ 'minify_css' ],
			'filtered'    => [ 'minify_css', 'optimize_css_delivery', 'plugin_imagify' ],
			'received'    => [ 'minify_css' ],
		],
		'expected' => [ 'minify_css', 'optimize_css_delivery', 'plugin_imagify' ],
	],
	'testFilterShouldKeepAnIdMadeOfDigitsAsAString' => [
		'config'   => [
			'plugin_list' => [ 'minify_css' ],
			'filtered'    => [ '123' ],
			'received'    => [ 'minify_css' ],
		],
		'expected' => [ '123' ],
	],
	'testEmptyFilterResultShouldGiveThePluginList' => [
		'config'   => [
			'plugin_list' => [ 'minify_css', 'lazyload' ],
			'filtered'    => [],
			'received'    => [ 'minify_css', 'lazyload' ],
		],
		'expected' => [ 'minify_css', 'lazyload' ],
	],
	'testUnusableFilterResultShouldGiveThePluginList' => [
		'config'   => [
			'plugin_list' => [ 'minify_css', 'lazyload' ],
			'filtered'    => [ 5, null, 'bad id', '' ],
			'received'    => [ 'minify_css', 'lazyload' ],
		],
		'expected' => [ 'minify_css', 'lazyload' ],
	],
	'testFilterShouldApplyWhenThePluginListIsEmpty' => [
		'config'   => [
			'plugin_list' => [],
			'filtered'    => [ 'remove_unused_css', 'lazyload' ],
			'received'    => [],
		],
		'expected' => [ 'remove_unused_css', 'lazyload' ],
	],
	'testEmptyFilterResultShouldKeepNothingToTestWhenThePluginListIsEmpty' => [
		'config'   => [
			'plugin_list' => [],
			'filtered'    => [],
			'received'    => [],
		],
		'expected' => [],
	],
	'testFilterShouldKeepOnlyTheFirstHundredOptions' => [
		'config'   => [
			'plugin_list' => [ 'minify_css' ],
			'filtered'    => $many,
			'received'    => [ 'minify_css' ],
		],
		'expected' => array_slice( $many, 0, 100 ),
	],
	'testFilterShouldKeepAnIdOf100Characters' => [
		'config'   => [
			'plugin_list' => [ 'minify_css' ],
			'filtered'    => [ $long ],
			'received'    => [ 'minify_css' ],
		],
		'expected' => [ $long ],
	],
	'testFilterShouldDropAnIdOf101Characters' => [
		'config'   => [
			'plugin_list' => [ 'minify_css' ],
			'filtered'    => [ $long . 'a', 'lazyload' ],
			'received'    => [ 'minify_css' ],
		],
		'expected' => [ 'lazyload' ],
	],
];
