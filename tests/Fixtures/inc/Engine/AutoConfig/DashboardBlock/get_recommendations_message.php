<?php

return [
	'testShouldDescribeTheStateOfTheRecommendationsNoPages' => [
		'config'   => [ 'tracked' => false, 'status' => 'completed' ],
		'expected' => 'no page is tracked',
	],
	'testShouldDescribeTheStateOfTheRecommendationsOtherLanguage' => [
		'config'   => [ 'tracked' => true, 'status' => 'expired' ],
		'expected' => 'language',
	],
	'testShouldDescribeTheStateOfTheRecommendationsFailed' => [
		'config'   => [ 'tracked' => true, 'status' => 'failed' ],
		'expected' => 'failed to load',
	],
	'testShouldDescribeTheStateOfTheRecommendationsLoading' => [
		'config'   => [ 'tracked' => true, 'status' => 'loading' ],
		'expected' => 'still loading',
	],
	'testShouldDescribeTheStateOfTheRecommendationsPending' => [
		'config'   => [ 'tracked' => true, 'status' => 'pending' ],
		'expected' => 'still loading',
	],
	'testShouldDescribeTheStateOfTheRecommendationsReady' => [
		'config'   => [ 'tracked' => true, 'status' => 'completed' ],
		'expected' => '',
	],
];
