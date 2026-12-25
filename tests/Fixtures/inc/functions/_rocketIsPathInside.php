<?php

// Paths are relative to a temporary directory holding cache/wp-rocket/example.org/, cache-other/ and outside/,
// plus the symlinks link -> cache and cache/escape -> outside.
return [
	'test_data' => [
		'shouldReturnTrueForBaseItself'                  => [
			'config'   => [
				'path' => 'cache',
				'base' => 'cache/',
			],
			'expected' => true,
		],
		'shouldReturnTrueForChild'                       => [
			'config'   => [
				'path' => 'cache/wp-rocket/example.org',
				'base' => 'cache',
			],
			'expected' => true,
		],
		'shouldReturnTrueForMissingChild'                => [
			'config'   => [
				'path' => 'cache/wp-rocket/missing/',
				'base' => 'cache',
			],
			'expected' => true,
		],
		'shouldReturnTrueForChildOfSymlinkedBase'        => [
			'config'   => [
				'path' => 'link/wp-rocket/example.org',
				'base' => 'link',
			],
			'expected' => true,
		],
		'shouldReturnFalseForSibling'                    => [
			'config'   => [
				'path' => 'outside',
				'base' => 'cache',
			],
			'expected' => false,
		],
		'shouldReturnFalseForSiblingWithSamePrefix'      => [
			'config'   => [
				'path' => 'cache-other',
				'base' => 'cache',
			],
			'expected' => false,
		],
		'shouldReturnFalseForDotSegmentsLeavingBase'     => [
			'config'   => [
				'path' => 'cache/wp-rocket/../../outside',
				'base' => 'cache',
			],
			'expected' => false,
		],
		'shouldReturnFalseForMissingPathWithDotSegments' => [
			'config'   => [
				'path' => 'cache/wp-rocket/../../missing',
				'base' => 'cache',
			],
			'expected' => false,
		],
		'shouldReturnFalseForSymlinkLeavingBase'         => [
			'config'   => [
				'path' => 'cache/escape',
				'base' => 'cache',
			],
			'expected' => false,
		],
		'shouldReturnTrueForSymlinkedChildWhenNotResolvingLinks' => [
			'config'   => [
				'path'          => 'cache/escape',
				'base'          => 'cache',
				'resolve_links' => false,
			],
			'expected' => true,
		],
		'shouldReturnFalseForDotSegmentsWhenNotResolvingLinks' => [
			'config'   => [
				'path'          => 'cache/wp-rocket/../../outside',
				'base'          => 'cache',
				'resolve_links' => false,
			],
			'expected' => false,
		],
		'shouldReturnFalseForSiblingWhenNotResolvingLinks' => [
			'config'   => [
				'path'          => 'outside',
				'base'          => 'cache',
				'resolve_links' => false,
			],
			'expected' => false,
		],
		'shouldReturnFalseForEmptyBase'                  => [
			'config'   => [
				'path' => 'cache',
				'base' => '',
			],
			'expected' => false,
		],
		'shouldReturnFalseForNullByte'                   => [
			'config'   => [
				'path' => "cache/wp-rocket/\0/example.org",
				'base' => 'cache',
			],
			'expected' => false,
		],
	],
];
