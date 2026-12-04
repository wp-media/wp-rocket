<?php

return [
	'mobileCache' => [
		'config'   => [ 'template' => 'settings/mobile-cache', 'data' => [ 'url' => 'https://docs.example.org/a', 'id' => 'abc' ] ],
		'expected' => [ 'prompt' => 'I need help with &#039;Tools&#039; &gt; &#039;Mobile Cache&#039;', 'count' => 1 ],
	],
	'dynamicLists' => [
		'config'   => [ 'template' => 'settings/dynamic-lists-update', 'data' => [ 'beacon' => [ 'url' => 'https://docs.example.org/a', 'id' => 'abc' ] ] ],
		'expected' => [ 'prompt' => 'I need help with &#039;Tools&#039; &gt; &#039;Update Inclusion and Exclusion Lists&#039;', 'count' => 1 ],
	],
	'googleFonts' => [
		'config'   => [ 'template' => 'settings/enable-google-fonts', 'data' => [ 'beacon' => [ 'url' => 'https://docs.example.org/a', 'id' => 'abc' ] ] ],
		'expected' => [ 'prompt' => 'I need help with &#039;Tools&#039; &gt; &#039;Enable Google Font Optimization&#039;', 'count' => 2 ],
	],
	'cpcssMobile' => [
		'config'   => [ 'template' => 'cpcss/activate-cpcss-mobile', 'data' => [ 'beacon' => [ 'url' => 'https://docs.example.org/a', 'id' => 'abc' ] ] ],
		'expected' => [ 'prompt' => 'I need help with &#039;Tools&#039; &gt; &#039;Load CSS asynchronously for mobile&#039;', 'count' => 2 ],
	],
];
