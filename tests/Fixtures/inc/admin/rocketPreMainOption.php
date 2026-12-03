<?php

return [
	'invalidPatternOpensTheAssistantFromMoreInfo' => [
		'config'   => [
			'newvalue' => [ 'exclude_css' => [ '/(unclosed' ] ],
		],
		'expected' => [
			'contains'     => [
				'data-wap-prompt="I need help with &#039;WP Rocket&#039; &gt; &#039;Invalid exclusion patterns&#039;"',
				'data-wpr_track_button="Documentation Link"',
				'data-wpr_track_context="General"',
				'target="_blank"',
				'>More info</a>',
			],
			'not_contains' => [ 'data-beacon-article' ],
		],
	],
];
