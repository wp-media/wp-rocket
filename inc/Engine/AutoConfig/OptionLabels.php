<?php
declare(strict_types=1);

namespace WP_Rocket\Engine\AutoConfig;

/**
 * Names the options of the readable log with the words of the settings page.
 *
 * The service writes option ids in its log lines. Only the option lists of the known line shapes are translated, and
 * only whole ids found in the map: any other line (plugin names, page addresses, versions) and any unknown id stay as the
 * service wrote them. The map is static because the settings field labels exist only on the settings page, not when
 * the log is opened.
 */
class OptionLabels {
	/**
	 * Start of every line of the service log: `2026-01-02 03:04:05 UTC  INFO   message`.
	 *
	 * @var string
	 */
	const LINE_PREFIX = '/^(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2} UTC {2}[A-Z]+ +)?(.*)$/Ds';

	/**
	 * Shapes of a message that carries options, each with the group holding the id list.
	 *
	 * @var string[]
	 */
	const MESSAGE_SHAPES = [
		'/^(Settings to test \(\d+\): )([a-z0-9_]+(?:, [a-z0-9_]+)*)()$/D',
		'/^()([a-z0-9_]+)( · (?:safe to use(?: \(.*\))?|not safe to use|already on, left as it was|could not be verified))$/D',
		'/^()([a-z0-9_]+(?:, [a-z0-9_]+)*)( · issue found(?: on \d+ pages?)?, testing in halves)$/D',
	];

	/**
	 * Gives the label of every option the service can test, by option id.
	 *
	 * @return array<string, string>
	 */
	public static function labels(): array {
		return [
			'manual_preload'             => __( 'Activate Preloading', 'rocket' ),
			'preload_links'              => __( 'Enable link preloading', 'rocket' ),
			'emoji'                      => __( 'Disable emojis', 'rocket' ),
			'minify_css'                 => __( 'Minify CSS files', 'rocket' ),
			'minify_js'                  => __( 'Minify JavaScript files', 'rocket' ),
			'minify_google_fonts'        => __( 'Optimize Google Fonts', 'rocket' ),
			'lazyload'                   => __( 'Enable for images', 'rocket' ),
			'lazyload_iframes'           => __( 'Enable for iframes and videos', 'rocket' ),
			'lazyload_youtube'           => __( 'Replace YouTube iframe with preview image', 'rocket' ),
			'image_dimensions'           => __( 'Add missing image dimensions', 'rocket' ),
			'host_fonts_locally'         => __( 'Self-host Google Fonts', 'rocket' ),
			'auto_preload_fonts'         => __( 'Preload fonts', 'rocket' ),
			'control_heartbeat'          => __( 'Control Heartbeat', 'rocket' ),
			'lazyload_css_bg_img'        => __( 'Enable for CSS background images', 'rocket' ),
			'remove_unused_css'          => __( 'Remove Unused CSS', 'rocket' ),
			'defer_all_js'               => __( 'Load JavaScript deferred', 'rocket' ),
			'delay_js'                   => __( 'Delay JavaScript execution', 'rocket' ),
			'database_revisions'         => __( 'Revisions', 'rocket' ),
			'database_auto_drafts'       => __( 'Auto Drafts', 'rocket' ),
			'database_trashed_posts'     => __( 'Trashed Posts', 'rocket' ),
			'database_spam_comments'     => __( 'Spam Comments', 'rocket' ),
			'database_trashed_comments'  => __( 'Trashed Comments', 'rocket' ),
			'database_all_transients'    => __( 'All transients', 'rocket' ),
			'database_optimize_tables'   => __( 'Optimize Tables', 'rocket' ),
			'schedule_automatic_cleanup' => __( 'Schedule Automatic Cleanup', 'rocket' ),
			'cdn'                        => __( 'Enable Content Delivery Network', 'rocket' ),
			'do_cloudflare'              => __( 'Cloudflare', 'rocket' ),
		];
	}

	/**
	 * Replaces the option ids by their labels in the lines of a service log that list options.
	 *
	 * @param string $text Log text.
	 *
	 * @return string The same text, with the ids of the option lists named with their label.
	 */
	public static function translate_log( string $text ): string {
		$labels = self::labels();
		$lines  = explode( "\n", $text );

		foreach ( $lines as $index => $line ) {
			if ( 1 !== preg_match( self::LINE_PREFIX, $line, $parts ) ) {
				continue;
			}

			$lines[ $index ] = $parts[1] . self::translate_message( $parts[2], $labels );
		}

		return implode( "\n", $lines );
	}

	/**
	 * Translates the message of a line when it has one of the known shapes.
	 *
	 * @param string   $message Message, without the time and level.
	 * @param string[] $labels  Labels by option id.
	 *
	 * @return string
	 */
	private static function translate_message( string $message, array $labels ): string {
		foreach ( self::MESSAGE_SHAPES as $shape ) {
			if ( 1 !== preg_match( $shape, $message, $parts ) ) {
				continue;
			}

			$ids = array_map(
				static function ( string $id ) use ( $labels ): string {
					return $labels[ $id ] ?? $id;
				},
				explode( ', ', $parts[2] )
			);

			return $parts[1] . implode( ', ', $ids ) . $parts[3];
		}

		return $message;
	}
}
