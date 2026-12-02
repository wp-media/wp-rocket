<?php

return [
	'widgetUsesTheRocketInsightsTitle' => [
		'config'   => [
			'view'            => 'widget',
			'recommendations' => [
			'status'          => 'completed',
			'recommendations' => [
				[
					'option_slug'    => 'delay_js',
					'title'          => 'Enable Delay JavaScript Execution',
					'description'    => 'Defer loading of non-critical JavaScript files.',
					'learn_more_url' => 'https://docs.example.org/delay-js',
				],
			],
		],
		],
		'expected' => [ 'prompt' => 'data-wap-prompt="I need help with &#039;Rocket Insights&#039; &gt; &#039;Enable Delay JavaScript Execution&#039;"' ],
	],
	'dashboardUsesTheDashboardTitle' => [
		'config'   => [
			'view'            => 'dashboard',
			'recommendations' => [
			'status'          => 'completed',
			'recommendations' => [
				[
					'option_slug'    => 'delay_js',
					'title'          => 'Enable Delay JavaScript Execution',
					'description'    => 'Defer loading of non-critical JavaScript files.',
					'learn_more_url' => 'https://docs.example.org/delay-js',
				],
			],
		],
		],
		'expected' => [ 'prompt' => 'data-wap-prompt="I need help with &#039;Dashboard&#039; &gt; &#039;Enable Delay JavaScript Execution&#039;"' ],
	],
];
