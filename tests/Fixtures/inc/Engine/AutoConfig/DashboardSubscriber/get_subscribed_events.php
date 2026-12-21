<?php

return [
	'testShouldSubscribeInTheRecommendationsSectionAndAfterIt' => [
		'config'   => [],
		'expected' => [
			'rocket_dashboard_recommendations_before_list' => 'render_block',
			'rocket_dashboard_content'                     => [ 'render_block', 21 ],
			'rocket_localize_admin_script'                 => 'add_localize_script_data',
		],
	],
];
