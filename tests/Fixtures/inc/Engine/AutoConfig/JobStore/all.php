<?php

return [
	'testShouldSurviveAnOptionThatIsNotAnArray' => [
		'config'   => [ 'saved' => 'garbage' ],
		'expected' => [],
	],
];
