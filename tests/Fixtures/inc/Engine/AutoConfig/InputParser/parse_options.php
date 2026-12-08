<?php

use WP_Rocket\Engine\AutoConfig\InputParser;

$too_many = [];

for ( $i = 0; $i <= InputParser::MAX_OPTIONS; $i++ ) {
	$too_many[] = 'option_' . $i;
}

return [
	'testOptionsShouldSplitOnCommasSpacesAndNewLinesAndKeepTheCase'     => [
		'config'   => [ 'text' => "minify_css, Delay_JS\nlazyload  lazyload\r\n,remove_unused_css" ],
		'expected' => [
			'error'  => '',
			'values' => [ 'minify_css', 'Delay_JS', 'lazyload', 'remove_unused_css' ],
		],
	],
	'testAnEmptyOptionsFieldShouldGiveNoOptions with separators only'   => [
		'config'   => [ 'text' => " \n , " ],
		'expected' => [ 'values' => [] ],
	],
	'testAnEmptyOptionsFieldShouldGiveNoOptions with an empty text'     => [
		'config'   => [ 'text' => '' ],
		'expected' => [ 'error' => '' ],
	],
	'testTooManyOptionsShouldBeRefused'                                 => [
		'config'   => [ 'text' => implode( ' ', $too_many ) ],
		'expected' => [
			'refused' => true,
			'values'  => [],
		],
	],
	'testTooManyOptionsShouldBeRefused with the maximum'                => [
		'config'   => [ 'text' => implode( ' ', array_slice( $too_many, 0, InputParser::MAX_OPTIONS ) ) ],
		'expected' => [ 'error' => '' ],
	],
	'testALongOptionNameShouldBeRefused'                                => [
		'config'   => [ 'text' => str_repeat( 'a', 101 ) ],
		'expected' => [ 'refused' => true ],
	],
	'testALongOptionNameShouldBeRefused with the maximum length'        => [
		'config'   => [ 'text' => str_repeat( 'a', 100 ) ],
		'expected' => [ 'error' => '' ],
	],
	'testAnOptionNameWithAControlCharacterShouldBeRefused'              => [
		'config'   => [ 'text' => "emoji, lazy\x1bload" ],
		'expected' => [
			'refused' => true,
			'values'  => [],
		],
	],
];
