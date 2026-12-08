<?php

return [
	'testABooleanShouldBeAccepted'  => [ 'config' => [ 'value' => true ], 'expected' => true ],
	'testAStringShouldBeAccepted'   => [ 'config' => [ 'value' => '0' ], 'expected' => true ],
	'testANumberShouldBeAccepted'   => [ 'config' => [ 'value' => 1 ], 'expected' => true ],
	'testAnArrayShouldBeRefused'    => [ 'config' => [ 'value' => [ '1' ] ], 'expected' => false ],
	'testNullShouldBeRefused'       => [ 'config' => [ 'value' => null ], 'expected' => false ],
];
