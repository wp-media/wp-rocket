<?php

return [
	'testShouldDoNothingWhenOldVersionIsEmpty' => [
		'old_version' => '',
		'expected'    => false,
	],
	'testShouldCleanWhenOldVersionIs3_24_3' => [
		'old_version' => '3.24.3',
		'expected'    => true,
	],
	'testShouldCleanWhenOldVersionIs3_18' => [
		'old_version' => '3.18',
		'expected'    => true,
	],
	'testShouldCleanWhenOldVersionIs3_24_4' => [
		'old_version' => '3.24.4',
		'expected'    => true,
	],
	'testShouldDoNothingWhenOldVersionIs3_24_5' => [
		'old_version' => '3.24.5',
		'expected'    => false,
	],
	'testShouldDoNothingWhenOldVersionIs3_25' => [
		'old_version' => '3.25',
		'expected'    => false,
	],
];
