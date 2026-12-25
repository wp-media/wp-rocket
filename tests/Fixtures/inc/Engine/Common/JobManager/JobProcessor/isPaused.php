<?php

return [
	'test_data' => [
		'testRocketInsightsPausedShouldReturnTrue' => [
			'config'   => [
				'type'   => 'rocket_insights',
				'paused' => [ 'rucss' => false, 'rocket_insights' => true ],
			],
			'expected' => true,
		],
		'testOnlyOtherTypePausedShouldReturnFalse' => [
			'config'   => [
				'type'   => 'rocket_insights',
				'paused' => [ 'rucss' => true, 'rocket_insights' => false ],
			],
			'expected' => false,
		],
		'testUnknownTypeShouldUseRucss' => [
			'config'   => [
				'type'   => 'unknown',
				'paused' => [ 'rucss' => true, 'rocket_insights' => false ],
			],
			'expected' => true,
		],
	],
];
