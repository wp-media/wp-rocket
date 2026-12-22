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
];
