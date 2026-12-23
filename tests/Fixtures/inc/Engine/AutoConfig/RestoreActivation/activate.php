<?php

return [
	'testActivationShouldHookTheRescheduleOnRocketActivation' => [
		'config'   => [ 'hook' => 'rocket_activation' ],
		'expected' => [ 'priority' => 10 ],
	],
];
