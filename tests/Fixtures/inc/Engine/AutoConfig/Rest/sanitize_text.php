<?php

return [
	'testOnlyTheEndShouldBeTrimmed'    => [
		'config'   => [ 'value' => "\n/caf%C3%A9/\n/a/\n\n" ],
		'expected' => "\n/caf%C3%A9/\n/a/",
	],
	'testAnOptionNameShouldStayAsTyped' => [
		'config'   => [ 'value' => "Minify_CSS,\ndelay_js" ],
		'expected' => "Minify_CSS,\ndelay_js",
	],
	'testAValueThatIsNotATextShouldBecomeEmpty' => [
		'config'   => [ 'value' => [ 'a' ] ],
		'expected' => '',
	],
];
