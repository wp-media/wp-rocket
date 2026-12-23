<?php

$valid = [
	'ref'      => '0f8fad5b-d9cb-469f-a165-70867728950e',
	'taken'    => 1000,
	'values'   => [ 'lazyload' => 1 ],
	'absent'   => [],
	'attempts' => 0,
	'next_try' => 0,
];

return [
	'testShouldGiveNullWithoutCopy' => [
		'config'   => [
			'now'    => 1000,
		],
		'expected' => [
			'result' => null,
			'kept'   => false,
		],
	],
	'testShouldGiveAValidCopy' => [
		'config'   => [
			'stored' => $valid,
			'now'    => 1000,
		],
		'expected' => [
			'result' => $valid,
			'kept'   => true,
		],
	],
	'testShouldGiveACopyWithTheAbsentSettings' => [
		'config'   => [
			'stored' => array_merge( $valid, [ 'absent' => [ 'lazyload_css_bg_img' ] ] ),
			'now'    => 1000,
		],
		'expected' => [
			'result' => array_merge( $valid, [ 'absent' => [ 'lazyload_css_bg_img' ] ] ),
			'kept'   => true,
		],
	],
	'testAWrongTypeAbsentShouldBeDeleted' => [
		'config'   => [
			'stored' => array_merge( $valid, [ 'absent' => 'lazyload_css_bg_img' ] ),
			'now'    => 1000,
		],
		'expected' => [
			'result' => null,
			'kept'   => false,
		],
	],
	'testANonStringAbsentSettingShouldBeDeleted' => [
		'config'   => [
			'stored' => array_merge( $valid, [ 'absent' => [ [ 'lazyload' ] ] ] ),
			'now'    => 1000,
		],
		'expected' => [
			'result' => null,
			'kept'   => false,
		],
	],
	'testShouldGiveACopyWithItsNextTry' => [
		'config'   => [
			'stored' => array_merge( $valid, [ 'next_try' => 1300 ] ),
			'now'    => 1000,
		],
		'expected' => [
			'result' => array_merge( $valid, [ 'next_try' => 1300 ] ),
			'kept'   => true,
		],
	],
	'testAWrongTypeNextTryShouldBeDeleted' => [
		'config'   => [
			'stored' => array_merge( $valid, [ 'next_try' => '1300' ] ),
			'now'    => 1000,
		],
		'expected' => [
			'result' => null,
			'kept'   => false,
		],
	],
	'testACopyWithoutAbsentShouldBeDeleted' => [
		'config'   => [
			'stored' => array_diff_key( $valid, [ 'absent' => true ] ),
			'now'    => 1000,
		],
		'expected' => [
			'result' => null,
			'kept'   => false,
		],
	],
	'testACopyWithoutNextTryShouldBeDeleted' => [
		'config'   => [
			'stored' => array_diff_key( $valid, [ 'next_try' => true ] ),
			'now'    => 1000,
		],
		'expected' => [
			'result' => null,
			'kept'   => false,
		],
	],
	'testAWrongTypeRefShouldBeDeleted' => [
		'config'   => [
			'stored' => array_merge( $valid, [ 'ref' => 12 ] ),
			'now'    => 1000,
		],
		'expected' => [
			'result' => null,
			'kept'   => false,
		],
	],
	'testAWrongTypeTakenShouldBeDeleted' => [
		'config'   => [
			'stored' => array_merge( $valid, [ 'taken' => '1000' ] ),
			'now'    => 1000,
		],
		'expected' => [
			'result' => null,
			'kept'   => false,
		],
	],
	'testAWrongTypeValuesShouldBeDeleted' => [
		'config'   => [
			'stored' => array_merge( $valid, [ 'values' => 'lazyload' ] ),
			'now'    => 1000,
		],
		'expected' => [
			'result' => null,
			'kept'   => false,
		],
	],
	'testAWrongTypeAttemptsShouldBeDeleted' => [
		'config'   => [
			'stored' => array_merge( $valid, [ 'attempts' => null ] ),
			'now'    => 1000,
		],
		'expected' => [
			'result' => null,
			'kept'   => false,
		],
	],
	'testANonArrayRecordShouldBeDeleted' => [
		'config'   => [
			'stored' => 'garbage',
			'now'    => 1000,
		],
		'expected' => [
			'result' => null,
			'kept'   => false,
		],
	],
	'testATakenFurtherThanTheStaleLimitAheadShouldBeDeleted' => [
		'config'   => [
			'stored' => $valid,
			'now'    => -2601,
		],
		'expected' => [
			'result' => null,
			'kept'   => false,
		],
	],
	'testATakenJustInsideTheStaleLimitAheadShouldBeKept' => [
		'config'   => [
			'stored' => $valid,
			'now'    => -2600,
		],
		'expected' => [
			'result' => $valid,
			'kept'   => true,
		],
	],
];
