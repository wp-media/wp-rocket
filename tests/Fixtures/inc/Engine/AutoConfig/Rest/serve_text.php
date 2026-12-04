<?php

return [
	'testShouldPrintTheTextAsIsAndTakeOverTheServing' => [
		'config'   => [ 'body' => "Job: 1\n<b>x</b> & y" ],
		'expected' => [ 'served' => true, 'output' => "Job: 1\n<b>x</b> & y" ],
	],
	'testShouldEscapeTheTextWhenThePlainTextHeadersCouldNotBeSent' => [
		'config'   => [ 'body' => '<script>alert(1)</script>', 'headers' => false ],
		'expected' => [ 'served' => true, 'output' => '&lt;script&gt;alert(1)&lt;/script&gt;' ],
	],
	'testAHeadRequestShouldPrintNothing' => [
		'config'   => [ 'body' => 'text', 'method' => 'HEAD' ],
		'expected' => [ 'served' => true, 'output' => '' ],
	],
	'testAnotherResponseShouldBeLeftToCore' => [
		'config'   => [ 'body' => 'text', 'own' => false ],
		'expected' => [ 'served' => false, 'output' => '', 'removed' => 0 ],
	],
];
