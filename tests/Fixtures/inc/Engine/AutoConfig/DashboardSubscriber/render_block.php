<?php

return [
	'testShouldRenderTheBlockForAUserWhoCanManageTheOptions' => [
		'config'   => [ 'capable' => true ],
		'expected' => [ 'renders' => 1 ],
	],
	'testShouldRenderNothingForOtherUsers' => [
		'config'   => [ 'capable' => false ],
		'expected' => [ 'renders' => 0 ],
	],
];
