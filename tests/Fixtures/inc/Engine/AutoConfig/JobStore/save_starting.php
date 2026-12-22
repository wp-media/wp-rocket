<?php

$target = function ( $id, $path ) {
	return [
		'id'  => $id,
		'url' => 'https://site.example.com' . $path,
	];
};

$many = array_map(
	function ( $number ) use ( $target ) {
		return $target( 'p' . $number, '/p' . $number . '/' );
	},
	range( 1, 12 )
);

return [
	'testShouldKeepTheLastFiftyJobsWithoutAutoload' => [
		'config'   => [ 'saves' => 55 ],
		'expected' => [
			'count'    => 50,
			'user_ids' => [
				0  => 6,
				49 => 55,
			],
			'autoload' => false,
		],
	],
	'testShouldKeepTheTargetsOfTheJob' => [
		'config'   => [
			'saves'   => 1,
			'targets' => [ $target( 'home', '/' ), $target( 'post', '/hello/' ) ],
		],
		'expected' => [
			'count'    => 1,
			'user_ids' => [ 0 => 1 ],
			'targets'  => [ $target( 'home', '/' ), $target( 'post', '/hello/' ) ],
			'autoload' => false,
		],
	],
	'testShouldKeepTheRefOfTheJob' => [
		'config'   => [
			'saves' => 1,
			'ref'   => '0f8fad5b-d9cb-469f-a165-70867728950e',
		],
		'expected' => [
			'count'    => 1,
			'user_ids' => [ 0 => 1 ],
			'ref'      => '0f8fad5b-d9cb-469f-a165-70867728950e',
			'autoload' => false,
		],
	],
	'testShouldHaveAnEmptyRefWithoutTheArgument' => [
		'config'   => [ 'saves' => 1 ],
		'expected' => [
			'count'    => 1,
			'user_ids' => [ 0 => 1 ],
			'ref'      => '',
			'autoload' => false,
		],
	],
	'testShouldHaveNoTargetsByDefault' => [
		'config'   => [ 'saves' => 1 ],
		'expected' => [
			'count'    => 1,
			'user_ids' => [ 0 => 1 ],
			'targets'  => [],
			'autoload' => false,
		],
	],
	'testShouldDropTheTargetsThatAreNotValid' => [
		'config'   => [
			'saves'   => 1,
			'targets' => [
				$target( 'home', '/' ),
				$target( 'bad id!', '/a/' ),
				$target( str_repeat( 'x', 65 ), '/b/' ),
				[ 'id' => 'ftp', 'url' => 'ftp://site.example.com/c/' ],
				[ 'id' => 'relative', 'url' => '/d/' ],
				[ 'id' => 'nohost', 'url' => 'https:///e/' ],
				[ 'id' => 'number', 'url' => 12 ],
				[ 'id' => 'nourl' ],
				'text',
			],
		],
		'expected' => [
			'count'    => 1,
			'user_ids' => [ 0 => 1 ],
			'targets'  => [ $target( 'home', '/' ) ],
			'autoload' => false,
		],
	],
	'testShouldDropAnAddressLongerThan300CharactersInsteadOfCuttingIt' => [
		'config'   => [
			'saves'   => 1,
			'targets' => [
				$target( 'home', '/' ),
				$target( 'long', '/' . str_repeat( 'a', 300 ) ),
				$target( 'limit', '/' . str_repeat( 'b', 300 - strlen( 'https://site.example.com/' ) ) ),
			],
		],
		'expected' => [
			'count'    => 1,
			'user_ids' => [ 0 => 1 ],
			'targets'  => [
				$target( 'home', '/' ),
				$target( 'limit', '/' . str_repeat( 'b', 300 - strlen( 'https://site.example.com/' ) ) ),
			],
			'autoload' => false,
		],
	],
	'testShouldKeepAtMostTenTargets' => [
		'config'   => [
			'saves'   => 1,
			'targets' => $many,
		],
		'expected' => [
			'count'    => 1,
			'user_ids' => [ 0 => 1 ],
			'targets'  => array_slice( $many, 0, 10 ),
			'autoload' => false,
		],
	],
];
