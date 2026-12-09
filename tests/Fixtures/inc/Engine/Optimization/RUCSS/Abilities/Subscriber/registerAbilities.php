<?php

return [
	'testShouldRegisterWhenAbilitiesAreEnabled'    => [
		'config'   => [ 'enabled' => true ],
		'expected' => [ 'registered' => true ],
	],
	'testShouldNotRegisterWhenAbilitiesAreDisabled' => [
		'config'   => [ 'enabled' => false ],
		'expected' => [ 'registered' => false ],
	],
];
