<?php

return [
	'testAStringShouldBeAccepted'      => [ 'config' => [ 'value' => "a\nb" ], 'expected' => true ],
	'testAnEmptyStringShouldBeAccepted' => [ 'config' => [ 'value' => '' ], 'expected' => true ],
	'testAnArrayShouldBeRefused'       => [ 'config' => [ 'value' => [ 'a' ] ], 'expected' => false ],
	'testANumberShouldBeRefused'       => [ 'config' => [ 'value' => 1 ], 'expected' => false ],
];
