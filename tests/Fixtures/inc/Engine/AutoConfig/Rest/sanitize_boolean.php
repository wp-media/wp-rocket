<?php

return [
	'testTrueShouldStayTrue'        => [ 'config' => [ 'value' => true ], 'expected' => true ],
	'testTheStringOneShouldBeTrue'  => [ 'config' => [ 'value' => '1' ], 'expected' => true ],
	'testTheStringTrueShouldBeTrue' => [ 'config' => [ 'value' => 'true' ], 'expected' => true ],
	'testFalseShouldStayFalse'      => [ 'config' => [ 'value' => false ], 'expected' => false ],
	'testTheStringZeroShouldBeFalse' => [ 'config' => [ 'value' => '0' ], 'expected' => false ],
	'testAnEmptyStringShouldBeFalse' => [ 'config' => [ 'value' => '' ], 'expected' => false ],
	'testAnUnknownWordShouldBeFalse' => [ 'config' => [ 'value' => 'maybe' ], 'expected' => false ],
];
