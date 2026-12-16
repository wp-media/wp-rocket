<?php

$plugin = 'wp-rocket/wp-rocket.php';

$remote = static function ( $version ) use ( $plugin ) {
	return (object) [
		'slug'        => 'wp-rocket',
		'plugin'      => $plugin,
		'new_version' => $version,
		'url'         => 'https://wp-rocket.me',
		'package'     => 'https://wp-rocket.me/wp-rocket.zip',
	];
};

return [
	'testShouldAddToResponseAndRemoveFromNoUpdateWhenNewerVersion' => [
		'config'   => [
			'remote'    => $remote( '3.1' ),
			'transient' => (object) [
				'response'  => [],
				'no_update' => [ $plugin => $remote( '3.0' ) ],
				'checked'   => [],
			],
		],
		'expected' => [
			'response'  => [ $plugin => $remote( '3.1' ) ],
			'no_update' => [],
			'checked'   => [ $plugin => '3.0' ],
		],
	],
	'testShouldAddToNoUpdateWhenSameVersion'        => [
		'config'   => [
			'remote'    => $remote( '3.0' ),
			'transient' => (object) [
				'response' => [],
				'checked'  => [],
			],
		],
		'expected' => [
			'response'  => [],
			'no_update' => [ $plugin => $remote( '3.0' ) ],
			'checked'   => [ $plugin => '3.0' ],
		],
	],
	'testShouldAddToNoUpdateWhenOlderRemoteVersion' => [
		'config'   => [
			'remote'    => $remote( '2.9' ),
			'transient' => (object) [
				'response'  => [],
				'no_update' => [],
				'checked'   => [],
			],
		],
		'expected' => [
			'response'  => [],
			'no_update' => [ $plugin => $remote( '2.9' ) ],
			'checked'   => [ $plugin => '3.0' ],
		],
	],
	'testShouldReturnWellFormedObjectWhenTransientIsNotObject' => [
		'config'   => [
			'remote'    => $remote( '3.0' ),
			'transient' => false,
		],
		'expected' => [
			'response'  => [],
			'no_update' => [ $plugin => $remote( '3.0' ) ],
			'checked'   => [ $plugin => '3.0' ],
		],
	],
	'testShouldReturnTransientUnchangedWhenRemoteDataIsError' => [
		'config'   => [
			'remote'    => new WP_Error( 'error', 'error' ),
			'transient' => (object) [ 'response' => [] ],
		],
		'expected' => (object) [ 'response' => [] ],
	],
];
