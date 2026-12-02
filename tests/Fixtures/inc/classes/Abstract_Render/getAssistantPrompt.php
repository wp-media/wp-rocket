<?php

$tracking = ' data-wpr_track_button="Documentation Link" data-wpr_track_context="General"';

return [
	'pageAndFeature' => [
		'config'   => [
			'page'    => 'JavaScript & CSS',
			'feature' => 'Combine JavaScript files',
		],
		'expected' => [
			'prompt'     => 'I need help with \'JavaScript & CSS\' > \'Combine JavaScript files\'',
			'attributes' => ' data-wap-prompt="I need help with &#039;JavaScript &amp; CSS&#039; &gt; &#039;Combine JavaScript files&#039;"' . $tracking,
		],
	],
	'markupIsStripped' => [
		'config'   => [
			'page'    => 'Content Delivery',
			'feature' => '<span class="rocketcdn-driver-js">RocketCDN</span> <em>settings</em>',
		],
		'expected' => [
			'prompt'     => 'I need help with \'Content Delivery\' > \'RocketCDN settings\'',
			'attributes' => ' data-wap-prompt="I need help with &#039;Content Delivery&#039; &gt; &#039;RocketCDN settings&#039;"' . $tracking,
		],
	],
	'emptyFeatureNamesOnlyThePage' => [
		'config'   => [
			'page'    => 'Tools',
			'feature' => '',
		],
		'expected' => [
			'prompt'     => 'I need help with \'Tools\'',
			'attributes' => ' data-wap-prompt="I need help with &#039;Tools&#039;"' . $tracking,
		],
	],
	'markupOnlyFeatureNamesOnlyThePage' => [
		'config'   => [
			'page'    => 'Tools',
			'feature' => '<span></span>',
		],
		'expected' => [
			'prompt'     => 'I need help with \'Tools\'',
			'attributes' => ' data-wap-prompt="I need help with &#039;Tools&#039;"' . $tracking,
		],
	],
	'attributeBreakingCharactersAreEscaped' => [
		'config'   => [
			'page'    => 'Page',
			'feature' => 'Say "hi" & <b>go</b>',
		],
		'expected' => [
			'prompt'     => 'I need help with \'Page\' > \'Say "hi" & go\'',
			'attributes' => ' data-wap-prompt="I need help with &#039;Page&#039; &gt; &#039;Say &quot;hi&quot; &amp; go&#039;"' . $tracking,
		],
	],
];
