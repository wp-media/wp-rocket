<?php

$stored = [
	'lazyload'         => 0,
	'lazyload_iframes' => 1,
	'lazyload_youtube' => 0,
];

return [
	'testShouldWriteTheValuesWithoutTheSanitizer' => [
		'config'   => [
			'stored' => $stored,
			'values' => [ 'lazyload' => 1, 'lazyload_iframes' => 0 ],
		],
		'expected' => [
			'result' => [ 'ok' => true, 'changed' => true, 'exact' => true ],
			'stored' => [ 'lazyload' => 1, 'lazyload_iframes' => 0, 'lazyload_youtube' => 0 ],
		],
	],
	'testValuesAlreadyStoredShouldBeOkAndUnchanged' => [
		'config'   => [
			'stored' => $stored,
			'values' => [ 'lazyload' => 0 ],
		],
		'expected' => [
			'result' => [ 'ok' => true, 'changed' => false, 'exact' => true ],
			'stored' => $stored,
		],
	],
	'testAnOlderDatabaseErrorShouldNotFailTheWrite' => [
		'config'   => [
			'stored'      => $stored,
			'values'      => [ 'lazyload' => 0 ],
			'older_error' => 'An earlier query failed.',
		],
		'expected' => [
			'result' => [ 'ok' => true, 'changed' => false, 'exact' => true ],
			'stored' => $stored,
		],
	],
	'testAFilterRevertingEveryKeyShouldBeOkButNotChanged' => [
		'config'   => [
			'stored'  => $stored,
			'values'  => [ 'lazyload' => 1 ],
			'reverts' => true,
		],
		'expected' => [
			'result' => [ 'ok' => true, 'changed' => false, 'exact' => false ],
			'stored' => $stored,
		],
	],
	'testADatabaseFailureShouldNotBeOk' => [
		'config'   => [
			'stored' => $stored,
			'values' => [ 'lazyload' => 1 ],
			'fails'  => true,
		],
		'expected' => [
			'result' => [ 'ok' => false, 'changed' => false, 'exact' => false ],
			'stored' => $stored,
		],
	],
	'testARowDeletedBeforeTheWriteShouldNotBeWrittenAndNotBeOk' => [
		'config'   => [
			'stored'  => $stored,
			'values'  => [ 'lazyload' => 1 ],
			'deleted' => true,
		],
		'expected' => [
			'result' => [ 'ok' => false, 'changed' => false, 'exact' => false ],
			'row'    => null,
			'writes' => 0,
		],
	],
	'testARowReadEmptyAfterTheWriteShouldNotBeOk' => [
		'config'   => [
			'stored' => $stored,
			'values' => [ 'lazyload' => 1 ],
			'empty'  => true,
		],
		'expected' => [
			'result' => [ 'ok' => false, 'changed' => false, 'exact' => false ],
			'stored' => [ 'lazyload' => 1 ],
			'writes' => 1,
		],
	],
	'testAScalarRowShouldNotBeWrittenAndNotBeOk' => [
		'config'   => [
			'stored' => $stored,
			'values' => [ 'lazyload' => 1 ],
			'scalar' => 'corrupt',
		],
		'expected' => [
			'result' => [ 'ok' => false, 'changed' => false, 'exact' => false ],
			'row'    => 'corrupt',
			'writes' => 0,
		],
	],
	'testASettingAbsentAtStartShouldBeRemovedAgain' => [
		'config'   => [
			'stored' => array_merge( $stored, [ 'lazyload_css_bg_img' => 1 ] ),
			'values' => [ 'lazyload' => 1 ],
			'unset'  => [ 'lazyload_css_bg_img' ],
		],
		'expected' => [
			'result'  => [ 'ok' => true, 'changed' => true, 'exact' => true ],
			'stored'  => [ 'lazyload' => 1, 'lazyload_iframes' => 1, 'lazyload_youtube' => 0 ],
			'missing' => [ 'lazyload_css_bg_img' ],
			'writes'  => 1,
		],
	],
	'testASettingAbsentAtStartThatComesBackShouldNotBeExact' => [
		'config'   => [
			'stored' => array_merge( $stored, [ 'lazyload_css_bg_img' => 1 ] ),
			'values' => [ 'lazyload' => 1 ],
			'unset'  => [ 'lazyload_css_bg_img' ],
			'readds' => true,
		],
		'expected' => [
			'result' => [ 'ok' => true, 'changed' => true, 'exact' => false ],
			'stored' => [ 'lazyload' => 1, 'lazyload_css_bg_img' => 1 ],
		],
	],
];
