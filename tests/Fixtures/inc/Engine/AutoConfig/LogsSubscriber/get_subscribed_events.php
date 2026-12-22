<?php

return [
	'testShouldSubscribeToTheMenuAndToThePagesContent' => [
		'config'   => [],
		'expected' => [
			'rocket_settings_menu_navigation' => 'add_menu_item',
			'rocket_settings_pages_content'   => 'render_page',
		],
	],
];
