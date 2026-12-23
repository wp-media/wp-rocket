<?php

/**
 * Builds the cached recommendations holding one recommendation.
 *
 * @param array $override Values replacing or adding to the recommendation fields.
 * @param array $remove   Recommendation fields to leave out.
 */
$build = function ( array $override = [], array $remove = [] ): array {
	$recommendation = array_merge(
		[
			'option_slug'    => 'delay_js',
			'title'          => 'Enable Delay JavaScript Execution',
			'description'    => 'Defer loading of non-critical JavaScript files.',
			'learn_more_url' => 'https://docs.example.org/delay-js',
		],
		$override
	);

	foreach ( $remove as $field ) {
		unset( $recommendation[ $field ] );
	}

	return [
		'status'          => 'completed',
		'recommendations' => [ $recommendation ],
	];
};

$with_title = 'data-wap-prompt="I need help with &#039;%s&#039; &gt; &#039;Enable Delay JavaScript Execution&#039;"';
$page_only  = 'data-wap-prompt="I need help with &#039;%s&#039;"';

return [
	'widgetUsesTheRocketInsightsTitle' => [
		'config'   => [
			'view'            => 'widget',
			'recommendations' => $build(),
		],
		'expected' => [ 'prompt' => sprintf( $with_title, 'Rocket Insights' ) ],
	],
	'dashboardUsesTheDashboardTitle' => [
		'config'   => [
			'view'            => 'dashboard',
			'recommendations' => $build(),
		],
		'expected' => [ 'prompt' => sprintf( $with_title, 'Dashboard' ) ],
	],
	'widgetWithoutATitleNamesOnlyThePage' => [
		'config'   => [
			'view'            => 'widget',
			'recommendations' => $build( [], [ 'title' ] ),
		],
		'expected' => [ 'prompt' => sprintf( $page_only, 'Rocket Insights' ) ],
	],
	'widgetWithANullTitleNamesOnlyThePage' => [
		'config'   => [
			'view'            => 'widget',
			'recommendations' => $build( [ 'title' => null ] ),
		],
		'expected' => [ 'prompt' => sprintf( $page_only, 'Rocket Insights' ) ],
	],
	'dashboardWithoutATitleNamesOnlyThePage' => [
		'config'   => [
			'view'            => 'dashboard',
			'recommendations' => $build( [], [ 'title' ] ),
		],
		'expected' => [ 'prompt' => sprintf( $page_only, 'Dashboard' ) ],
	],
	'dashboardWithANullTitleNamesOnlyThePage' => [
		'config'   => [
			'view'            => 'dashboard',
			'recommendations' => $build( [ 'title' => null ] ),
		],
		'expected' => [ 'prompt' => sprintf( $page_only, 'Dashboard' ) ],
	],
	'widgetWithAnArrayTitleNamesOnlyThePage' => [
		'config'   => [
			'view'            => 'widget',
			'recommendations' => $build( [ 'title' => [ 'Enable Delay JavaScript Execution' ] ] ),
		],
		'expected' => [ 'prompt' => sprintf( $page_only, 'Rocket Insights' ) ],
	],
	'dashboardWithAnArrayTitleNamesOnlyThePage' => [
		'config'   => [
			'view'            => 'dashboard',
			'recommendations' => $build( [ 'title' => [ 'Enable Delay JavaScript Execution' ] ] ),
		],
		'expected' => [ 'prompt' => sprintf( $page_only, 'Dashboard' ) ],
	],
];
