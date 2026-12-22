<?php

return [
	'testShouldProvideAndBuildTheRestoreActivationWithOnlyTheOptionsApi' => [
		'config'   => [ 'service' => 'auto_config_restore_activation' ],
		'expected' => [ 'class' => WP_Rocket\Engine\AutoConfig\RestoreActivation::class ],
	],
];
