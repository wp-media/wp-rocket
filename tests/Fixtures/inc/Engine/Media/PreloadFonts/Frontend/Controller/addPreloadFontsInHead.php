<?php

$existing_item = [
	'open_tag' => '<link',
	'href'     => 'https://example.org/style.css',
	'rel'      => 'stylesheet',
];

$preload = function ( $href ) {
	return [
		'open_tag' => '<link',
		'href'     => $href,
		'as'       => 'font',
		0          => 'crossorigin',
		'rel'      => 'preload',
		1          => 'data-rocket-preload',
	];
};

$row = function ( array $fonts ) {
	return [
		'status' => 'completed',
		'fonts'  => json_encode( $fonts ),
	];
};

return [
	'testShouldReturnItemsWhenNotAllowed'                => [
		'config'   => [
			'is_allowed' => false,
			'row'        => $row( [ 'https://example.org/font.woff2' ] ),
			'items'      => [ $existing_item ],
		],
		'expected' => [ $existing_item ],
	],
	'testShouldReturnItemsWhenNoRow'                     => [
		'config'   => [
			'is_allowed' => true,
			'row'        => null,
			'items'      => [ $existing_item ],
		],
		'expected' => [ $existing_item ],
	],
	'testShouldPreloadFontsFromHostsThePageUses'         => [
		'config'   => [
			'is_allowed' => true,
			'row'        => $row( [ 'https://example.org/font.woff2', 'https://fonts.gstatic.com/s/roboto/a.woff2' ] ),
			'items'      => [ $existing_item ],
		],
		'expected' => [
			$existing_item,
			$preload( 'https://example.org/font.woff2' ),
			$preload( 'https://fonts.gstatic.com/s/roboto/a.woff2' ),
		],
	],
	'testShouldSkipFontsFromHostsThePageDoesNotUse'      => [
		'config'   => [
			'is_allowed' => true,
			'row'        => $row( [ 'https://attacker.example/x.woff2', 'https://example.org/font.woff2' ] ),
			'disallowed' => [ 'https://attacker.example/x.woff2' ],
			'items'      => [ $existing_item ],
		],
		'expected' => [
			$existing_item,
			$preload( 'https://example.org/font.woff2' ),
		],
	],
	'testShouldReturnItemsWhenNoFontIsAllowed'           => [
		'config'   => [
			'is_allowed' => true,
			'row'        => $row( [ 'https://attacker.example/x.woff2' ] ),
			'disallowed' => [ 'https://attacker.example/x.woff2' ],
			'items'      => [ $existing_item ],
		],
		'expected' => [ $existing_item ],
	],
];
