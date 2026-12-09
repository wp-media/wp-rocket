<?php

$more_info = '<a href="https://docs.example.org/a" data-wpr-more-info data-beacon-article="abc" target="_blank" rel="noopener noreferrer">More info</a>';
$tracking  = ' data-wpr_track_button="Documentation Link" data-wpr_track_context="General"';
$settings  = [
	'page_slug' => [
		'title'    => 'Page title',
		'sections' => [
			'section_id' => [ 'title' => 'Section title' ],
		],
	],
];

/**
 * Builds the converted link for a prompt, as printed by the field.
 *
 * @param string $prompt Escaped prompt.
 * @param string $text   Link text.
 */
$converted = function ( string $prompt, string $text = 'More info' ) use ( $tracking ) {
	return '<a href="https://docs.example.org/a" target="_blank" rel="noopener noreferrer" data-wap-prompt="' . $prompt . '"' . $tracking . '>' . $text . '</a>';
};

return [
	'descriptionUsesThePageTitleAndTheLabel' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'        => 'text',
				'label'       => 'Combine <b>JS</b> files',
				'page'        => 'page_slug',
				'section'     => 'section_id',
				'description' => 'Text. ' . $more_info,
			],
		],
		'expected' => [
			'description' => 'Text. ' . $converted( 'I need help with &#039;Page title&#039; &gt; &#039;Combine JS files&#039;' ),
		],
	],
	'helperStringIsConverted' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'    => 'text',
				'label'   => 'Fallback critical CSS',
				'page'    => 'page_slug',
				'section' => 'section_id',
				'helper'  => 'Helper. ' . $more_info,
			],
		],
		'expected' => [
			'helper' => 'Helper. ' . $converted( 'I need help with &#039;Page title&#039; &gt; &#039;Fallback critical CSS&#039;' ),
		],
	],
	'helperArrayIsConvertedEntryByEntry' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'    => 'textarea',
				'label'   => 'Excluded CSS',
				'page'    => 'page_slug',
				'section' => 'section_id',
				'helper'  => [
					'Plain helper.',
					'3rd party. ' . $more_info,
				],
			],
		],
		'expected' => [
			'helper' => [
				'Plain helper.',
				'3rd party. ' . $converted( 'I need help with &#039;Page title&#039; &gt; &#039;Excluded CSS&#039;' ),
			],
		],
	],
	'radioOptionDescriptionAndWarningUseTheOptionLabel' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'    => 'radio_buttons',
				'label'   => 'CSS delivery',
				'page'    => 'page_slug',
				'section' => 'section_id',
				'options' => [
					'rucss' => [
						'label'       => 'Remove Unused CSS',
						'description' => 'RUCSS. ' . $more_info,
						'warning'     => [
							'title'       => 'Warning',
							'description' => 'Careful. ' . $more_info,
						],
					],
					'async' => [
						'label'       => 'Load CSS asynchronously',
						'description' => 'Async. ' . $more_info,
					],
				],
			],
		],
		'expected' => [
			'options' => [
				'rucss' => [
					'label'       => 'Remove Unused CSS',
					'description' => 'RUCSS. ' . $converted( 'I need help with &#039;Page title&#039; &gt; &#039;Remove Unused CSS&#039;' ),
					'warning'     => [
						'title'       => 'Warning',
						'description' => 'Careful. ' . $converted( 'I need help with &#039;Page title&#039; &gt; &#039;Remove Unused CSS&#039;' ),
					],
				],
				'async' => [
					'label'       => 'Load CSS asynchronously',
					'description' => 'Async. ' . $converted( 'I need help with &#039;Page title&#039; &gt; &#039;Load CSS asynchronously&#039;' ),
				],
			],
		],
	],
	'emptyLabelFallsBackToTheSectionTitle' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'        => 'text',
				'page'        => 'page_slug',
				'section'     => 'section_id',
				'description' => $more_info,
			],
		],
		'expected' => [
			'description' => $converted( 'I need help with &#039;Page title&#039; &gt; &#039;Section title&#039;' ),
		],
	],
	'emptyLabelWithoutSectionNamesOnlyThePage' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'        => 'text',
				'page'        => 'page_slug',
				'description' => $more_info,
			],
		],
		'expected' => [
			'description' => $converted( 'I need help with &#039;Page title&#039;' ),
		],
	],
	'unknownPageDoesNotBreakTheLookup' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'        => 'text',
				'label'       => 'Orphan field',
				'description' => $more_info,
			],
		],
		'expected' => [
			'description' => $converted( 'I need help with &#039;&#039; &gt; &#039;Orphan field&#039;' ),
		],
	],
	'translatedLinkTextIsStillConverted' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'        => 'text',
				'label'       => 'Combine JavaScript files',
				'page'        => 'page_slug',
				'section'     => 'section_id',
				'description' => 'Texte. <a href="https://docs.example.org/a" data-wpr-more-info data-beacon-article="abc" target="_blank" rel="noopener noreferrer">Plus d\'infos</a>',
			],
		],
		'expected' => [
			'description' => 'Texte. ' . $converted( 'I need help with &#039;Page title&#039; &gt; &#039;Combine JavaScript files&#039;', 'Plus d\'infos' ),
		],
	],
	'linksWithoutTheMarkerStayOnBeacon' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'        => 'text',
				'label'       => 'User cache',
				'page'        => 'page_slug',
				'section'     => 'section_id',
				'description' => '<a href="https://docs.example.org/b" data-beacon-article="def" target="_blank">Learn more</a>',
				'helper'      => 'No link at all.',
			],
		],
		'expected' => [
			'description' => '<a href="https://docs.example.org/b" data-beacon-article="def" target="_blank">Learn more</a>',
			'helper'      => 'No link at all.',
		],
	],
	'markerWithoutBeaconArticleIsOnlyRemoved' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'        => 'text',
				'label'       => 'Some field',
				'page'        => 'page_slug',
				'section'     => 'section_id',
				'description' => '<a href="https://docs.example.org/c" data-wpr-more-info target="_blank">More info</a>',
			],
		],
		'expected' => [
			'description' => '<a href="https://docs.example.org/c" target="_blank">More info</a>',
		],
	],
	'fieldStoredWithoutPageAndSectionUsesTheRenderedOnes' => [
		'config'   => [
			'settings' => $settings,
			'page'     => 'page_slug',
			'section'  => 'section_id',
			'field'    => [
				'type'        => 'text',
				'label'       => 'Combine JavaScript files',
				'description' => $more_info,
			],
		],
		'expected' => [
			'description' => $converted( 'I need help with &#039;Page title&#039; &gt; &#039;Combine JavaScript files&#039;' ),
		],
	],
	'emptyLabelOfAFieldStoredWithoutSectionUsesTheRenderedSection' => [
		'config'   => [
			'settings' => $settings,
			'page'     => 'page_slug',
			'section'  => 'section_id',
			'field'    => [
				'type'        => 'text',
				'description' => $more_info,
			],
		],
		'expected' => [
			'description' => $converted( 'I need help with &#039;Page title&#039; &gt; &#039;Section title&#039;' ),
		],
	],
	'italicHintOfTheLabelIsLeftOutOfThePrompt' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'        => 'text',
				'label'       => 'Combine JavaScript files <em>(Enable Minify JavaScript files to select)</em>',
				'page'        => 'page_slug',
				'section'     => 'section_id',
				'description' => $more_info,
			],
		],
		'expected' => [
			'description' => $converted( 'I need help with &#039;Page title&#039; &gt; &#039;Combine JavaScript files&#039;' ),
		],
	],
	'lineBreakInTheLabelBecomesASpaceInThePrompt' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'        => 'text',
				'label'       => 'Specify time after which the global cache is cleared<br>(0 = unlimited )',
				'page'        => 'page_slug',
				'section'     => 'section_id',
				'description' => 'Reduce lifespan. <a href="https://docs.example.org/a" data-wpr-more-info data-beacon-article="abc" target="_blank" rel="noopener noreferrer">Why?</a>',
			],
		],
		'expected' => [
			'description' => 'Reduce lifespan. ' . $converted( 'I need help with &#039;Page title&#039; &gt; &#039;Specify time after which the global cache is cleared (0 = unlimited )&#039;', 'Why?' ),
		],
	],
	'inputAttributesOfAnArrayAreBuilt' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'       => 'text',
				'label'      => 'Number',
				'page'       => 'page_slug',
				'section'    => 'section_id',
				'input_attr' => [
					'disabled' => 1,
					'min'      => '0',
				],
			],
		],
		'expected' => [
			'input_attr' => ' disabled min="0"',
		],
	],
	'disabledInputAttributeIsOmittedWhenNotOne' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'       => 'text',
				'label'      => 'Number',
				'page'       => 'page_slug',
				'section'    => 'section_id',
				'input_attr' => [
					'disabled' => 0,
					'max'      => '5',
				],
			],
		],
		'expected' => [
			'input_attr' => ' max="5"',
		],
	],
	'inputAttributesOfANonArrayGiveNothingAndDoNotFatal' => [
		'config'   => [
			'settings' => $settings,
			'field'    => [
				'type'       => 'text',
				'label'      => 'Number',
				'page'       => 'page_slug',
				'section'    => 'section_id',
				'input_attr' => 'min="0"',
			],
		],
		'expected' => [
			'input_attr' => '',
		],
	],
];
