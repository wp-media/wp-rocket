<?php

$row = [
	'status'   => 'completed',
	'url'      => 'http://example.org',
	'lcp'      => json_encode( (object) [
		'type' => 'img',
		'src'  => 'http://example.org/wp-content/uploads/image.jpg',
	] ),
	'viewport' => json_encode( [
		0 => (object) [
			'type' => 'img',
			'src'  => 'http://example.org/wp-content/uploads/image.jpg',
		],
	] ),
];

return [
	'testShouldTruncateWhenActiveThemeIsOptedIn'  => [
		'config'   => [ 'type' => 'theme', 'item' => 'active_theme', 'opt_in' => true, 'rows' => [ $row ] ],
		'expected' => 0,
	],
	'testShouldTruncateWhenActivePluginIsOptedIn' => [
		'config'   => [ 'type' => 'plugin', 'item' => 'active_plugin', 'opt_in' => true, 'rows' => [ $row ] ],
		'expected' => 0,
	],
	'testShouldKeepDataByDefault'                 => [
		'config'   => [ 'type' => 'theme', 'item' => 'active_theme', 'opt_in' => false, 'rows' => [ $row ] ],
		'expected' => 1,
	],
	'testShouldKeepDataWhenInactiveThemeIsOptedIn' => [
		'config'   => [ 'type' => 'theme', 'item' => 'inactive_theme', 'opt_in' => true, 'rows' => [ $row ] ],
		'expected' => 1,
	],
];
