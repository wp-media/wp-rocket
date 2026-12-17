<?php

$a = 'CONFIG--01HZX0000000000000000000AA';
$b = 'CONFIG--01HZX0000000000000000000BB';
$c = 'CONFIG--01HZX0000000000000000000CC';

$url = function ( $id ) {
	return 'https://site.example.com/wp-json/wp-rocket/v1/auto-config/jobs/' . $id . '/log?_wpnonce=abc123&format=text';
};

return [
	'testShouldGiveNoRowWhenThereIsNoJob' => [
		'config'   => [ 'jobs' => [] ],
		'expected' => [ 'ids' => [] ],
	],
	'testShouldListTheMostRecentlyStartedFirst' => [
		'config'   => [
			'jobs' => [
				[ 'id' => $a, 'started' => 1000 ],
				[ 'id' => $b, 'started' => 3000 ],
				[ 'id' => $c, 'started' => 2000 ],
			],
		],
		'expected' => [ 'ids' => [ $b, $c, $a ] ],
	],
	'testShouldSortByStartTimeAndNotBeTheReverseOfTheStoreOrder' => [
		'config'   => [
			'jobs' => [
				[ 'id' => $b, 'started' => 3000 ],
				[ 'id' => $a, 'started' => 1000 ],
				[ 'id' => $c, 'started' => 2000 ],
			],
		],
		'expected' => [ 'ids' => [ $b, $c, $a ] ],
	],
	'testJobsStartedAtTheSameTimeShouldKeepTheOrderOfTheStore' => [
		'config'   => [
			'jobs' => [
				[ 'id' => $a, 'started' => 5000 ],
				[ 'id' => $b, 'started' => 5000 ],
				[ 'id' => $c, 'started' => 5000 ],
			],
		],
		'expected' => [ 'ids' => [ $a, $b, $c ] ],
	],
	'testAJobWithoutAStartTimeShouldComeLast' => [
		'config'   => [
			'jobs' => [
				[ 'id' => $a ],
				[ 'id' => $b, 'started' => 1000 ],
			],
		],
		'expected' => [
			'ids'    => [ $b, $a ],
			'labels' => [ '1970-01-01 02:16 CEST', '' ],
		],
	],
	'testTheDateAndTimeShouldBeInTheSiteTimezoneWithItsFormat' => [
		'config'   => [
			'jobs' => [ [ 'id' => $a, 'started' => 1700000000 ] ],
		],
		// 2023-11-14 22:13:20 UTC, two hours ahead for the site.
		'expected' => [
			'ids'    => [ $a ],
			'labels' => [ '2023-11-15 00:13 CEST' ],
		],
	],
	'testEachRowShouldHaveTheAddressOfTheReadableLog' => [
		'config'   => [
			'jobs' => [ [ 'id' => $a, 'started' => 1000 ] ],
		],
		'expected' => [
			'ids'      => [ $a ],
			'log_urls' => [ $url( $a ) ],
		],
	],
	'testAJobWithoutAServiceJobIdShouldBeListedWithoutAnAddress' => [
		'config'   => [
			'jobs' => [
				[ 'id' => '', 'started' => 2000 ],
				[ 'id' => $a, 'started' => 1000 ],
			],
		],
		'expected' => [
			'ids'      => [ '', $a ],
			'log_urls' => [ '', $url( $a ) ],
		],
	],
	'testShouldKeepAtMostFiftyRowsWithTheNewestOnes' => [
		'config'   => [ 'count' => 60 ],
		'expected' => [
			'count'     => 50,
			'first_ids' => [ 'CONFIG--01HZX' . sprintf( '%021d', 59 ), 'CONFIG--01HZX' . sprintf( '%021d', 58 ) ],
		],
	],
];
