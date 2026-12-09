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
			'feature' => '<span class="rocketcdn-driver-js">RocketCDN</span> <b>settings</b>',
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
	'italicHintIsRemovedFromTheLabel' => [
		'config'   => [
			'page'    => 'JavaScript & CSS',
			'feature' => 'Combine JavaScript files <em>(Enable Minify JavaScript files to select)</em>',
		],
		'expected' => [
			'prompt' => 'I need help with \'JavaScript & CSS\' > \'Combine JavaScript files\'',
		],
	],
	'italicHintWithParenthesesOutsideIsRemoved' => [
		'config'   => [
			'page'    => 'Page',
			'feature' => 'Some option (<em class="hint">needs another option</em>) here',
		],
		'expected' => [
			'prompt' => 'I need help with \'Page\' > \'Some option here\'',
		],
	],
	'labelMadeOfAHintOnlyNamesOnlyThePage' => [
		'config'   => [
			'page'    => 'Tools',
			'feature' => '<em>(hint)</em>',
		],
		'expected' => [
			'prompt' => 'I need help with \'Tools\'',
		],
	],
	'lineBreakOfTheLabelIsASpace' => [
		'config'   => [
			'page'    => 'Cache Rules',
			'feature' => 'Specify time after which the global cache is cleared<br>(0 = unlimited )',
		],
		'expected' => [
			'prompt' => 'I need help with \'Cache Rules\' > \'Specify time after which the global cache is cleared (0 = unlimited )\'',
		],
	],
];
