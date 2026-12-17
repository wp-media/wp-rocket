<?php

return [
	'testAUserWithTheCapabilityShouldBeAllowed'    => [
		'config'   => [ 'capable' => true ],
		'expected' => true,
	],
	'testAUserWithoutTheCapabilityShouldBeRefused' => [
		'config'   => [ 'capable' => false ],
		'expected' => false,
	],
];
