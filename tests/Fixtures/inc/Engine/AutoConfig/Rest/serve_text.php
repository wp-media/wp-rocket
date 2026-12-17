<?php

return [
	'testShouldPrintTheTextAsIsAndTakeOverTheServing' => [
		'config'   => [ 'body' => "Job: 1\n<b>x</b> & y" ],
		'expected' => [ 'served' => true, 'output' => "Job: 1\n<b>x</b> & y", 'header_calls' => 1 ],
	],
	'testShouldEscapeTheTextWhenThePlainTextHeadersCouldNotBeSent' => [
		'config'   => [ 'body' => '<script>alert(1)</script>', 'headers' => false ],
		'expected' => [ 'served' => true, 'output' => '&lt;script&gt;alert(1)&lt;/script&gt;', 'header_calls' => 1 ],
	],
	'testAHeadRequestShouldGetTheTextHeadersAndNoBody' => [
		'config'   => [ 'body' => 'text', 'method' => 'HEAD' ],
		'expected' => [ 'served' => true, 'output' => '', 'header_calls' => 1 ],
	],
	'testAnotherResponseShouldBeLeftToCore' => [
		'config'   => [ 'body' => 'text', 'own' => false ],
		'expected' => [ 'served' => false, 'output' => '', 'header_calls' => 0 ],
	],
	'testTheLogShouldBeServedOnlyOnce' => [
		'config'   => [ 'body' => 'text' ],
		'expected' => [ 'served' => true, 'output' => 'text', 'header_calls' => 1, 'again' => false ],
	],
];
