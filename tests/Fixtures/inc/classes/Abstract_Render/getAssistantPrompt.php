<?php

return [
	'pageAndFeature' => [
		'config'   => [
			'page'    => 'JavaScript & CSS',
			'feature' => 'Combine JavaScript files',
		],
		'expected' => [
			'prompt' => 'I need help with \'JavaScript & CSS\' > \'Combine JavaScript files\'',
		],
	],
	'markupIsStripped' => [
		'config'   => [
			'page'    => 'Content Delivery',
			'feature' => '<span class="rocketcdn-driver-js">RocketCDN</span> <em>settings</em>',
		],
		'expected' => [
			'prompt' => 'I need help with \'Content Delivery\' > \'RocketCDN settings\'',
		],
	],
	'emptyFeatureNamesOnlyThePage' => [
		'config'   => [
			'page'    => 'Tools',
			'feature' => '',
		],
		'expected' => [
			'prompt' => 'I need help with \'Tools\'',
		],
	],
	'markupOnlyFeatureNamesOnlyThePage' => [
		'config'   => [
			'page'    => 'Tools',
			'feature' => '<span></span>',
		],
		'expected' => [
			'prompt' => 'I need help with \'Tools\'',
		],
	],
	'attributeBreakingCharactersAreEscaped' => [
		'config'   => [
			'page'    => 'Page',
			'feature' => 'Say "hi" & <b>go</b>',
		],
		'expected' => [
			'prompt' => 'I need help with \'Page\' > \'Say "hi" & go\'',
		],
	],
];
